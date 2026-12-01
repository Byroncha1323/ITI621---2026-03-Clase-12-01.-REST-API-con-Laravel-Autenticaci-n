#!/usr/bin/env python3
"""Prepara los cinco laboratorios y los entornos privados de Bruno sin borrar datos."""
import base64
import hashlib
import hmac
import json
import os
from pathlib import Path
import re
import secrets
import sqlite3
import subprocess
import time

ROOT = Path(__file__).resolve().parents[1]
PROJECTS = sorted(ROOT.glob('Proyecto-*'))
NAMES = ['Sanctum', 'JWT', 'Passport', 'API-Key', 'Basic-Auth']
LOCAL = ROOT / '.local'


def run(project, *args):
    result = subprocess.run(args, cwd=project, text=True, capture_output=True)
    if result.returncode:
        raise RuntimeError(f'{project.name}: {args[0:3]}\n{result.stdout}\n{result.stderr}')
    return result.stdout


def env_read(path):
    return dict(line.split('=', 1) for line in path.read_text().splitlines() if line and not line.startswith('#') and '=' in line)


def b64(data):
    return base64.urlsafe_b64encode(data).decode().rstrip('=')


def jwt_parts(claims, algorithm):
    return '.'.join(b64(json.dumps(value, separators=(',', ':')).encode()) for value in [{'typ': 'JWT', 'alg': algorithm}, claims])


def main():
    LOCAL.mkdir(exist_ok=True, mode=0o700)
    for index, (project, name) in enumerate(zip(PROJECTS, NAMES), 1):
        if not (project / 'vendor/autoload.php').exists():
            subprocess.run(['composer', 'install', '--no-interaction', '--prefer-dist'], cwd=project, check=True)
        env = project / '.env'
        if not env.exists():
            env.write_text((project / '.env.example').read_text())
            env.chmod(0o600)
        values = env_read(env)
        updates = {}
        if not values.get('APP_KEY'):
            updates['APP_KEY'] = 'base64:' + base64.b64encode(secrets.token_bytes(32)).decode()
        if not values.get('DEMO_USER_PASSWORD'):
            updates['DEMO_USER_PASSWORD'] = secrets.token_hex(18)
        if name == 'JWT' and not values.get('JWT_SECRET'):
            updates['JWT_SECRET'] = secrets.token_hex(64)
        content = env.read_text()
        for key, value in updates.items():
            if re.search(rf'^{key}=', content, re.M):
                content = re.sub(rf'^{key}=.*$', f'{key}={value}', content, flags=re.M)
            else:
                content += f'\n{key}={value}\n'
        env.write_text(content)
        values.update(updates)
        if values.get('APP_ENV') != 'local' or values.get('DB_CONNECTION') != 'sqlite':
            raise RuntimeError('Este preparador solo acepta APP_ENV=local y SQLite; configure otros entornos manualmente.')
        db = project / 'database/database.sqlite'
        db.touch(exist_ok=True)
        run(project, 'php', 'artisan', 'config:clear', '--no-interaction')
        run(project, 'php', 'artisan', 'migrate', '--seed', '--no-interaction')
        variables = {'base_url': f'https://localhost:{8440 + index}', 'email': 'ana.morales@institucion.edu.cr', 'password': values['DEMO_USER_PASSWORD']}
        if name == 'JWT':
            now = int(time.time())
            with sqlite3.connect(db) as connection:
                user_id = connection.execute('SELECT id FROM users WHERE email=?', (variables['email'],)).fetchone()[0]
            claims = {'iss': variables['base_url'], 'sub': str(user_id), 'iat': now - 7200, 'nbf': now - 7200, 'exp': now - 3600, 'jti': secrets.token_hex(16), 'prv': hashlib.sha1(b'App\\Models\\User').hexdigest()}
            unsigned = jwt_parts(claims, 'HS256')
            variables['expired_token'] = unsigned + '.' + b64(hmac.new(values['JWT_SECRET'].encode(), unsigned.encode(), hashlib.sha256).digest())
        if name == 'Passport':
            if not (project / 'storage/oauth-private.key').exists():
                run(project, 'php', 'artisan', 'passport:keys', '--no-interaction')
            output = run(project, 'php', 'artisan', 'passport:client', '--client', '--name=Sistema de Biblioteca', '--no-interaction', '--no-ansi')
            for label, key in [('Client ID', 'client_id'), ('Client Secret', 'client_secret')]:
                match = re.search(label + r'\s+\.+\s+(\S+)', output)
                if not match:
                    raise RuntimeError('No se pudo leer la salida de passport:client.')
                variables[key] = match.group(1)
            now = int(time.time())
            token_id = secrets.token_hex(40)
            claims = {'aud': variables['client_id'], 'sub': variables['client_id'], 'iat': now - 7200, 'nbf': now - 7200, 'exp': now - 3600, 'jti': token_id, 'scopes': ['estudiantes:read']}
            unsigned = jwt_parts(claims, 'RS256')
            signature = subprocess.run(['openssl', 'dgst', '-sha256', '-sign', str(project / 'storage/oauth-private.key')], input=unsigned.encode(), capture_output=True, check=True).stdout
            variables['expired_token'] = unsigned + '.' + b64(signature)
            with sqlite3.connect(db) as connection:
                connection.execute('INSERT INTO oauth_access_tokens (id, client_id, scopes, revoked, expires_at) VALUES (?, ?, ?, 0, datetime("now", "-1 hour"))', (token_id, variables['client_id'], '["estudiantes:read"]'))
        if name == 'API-Key':
            for client_name, variable in [('Portal de Becas', 'api_key'), ('Sistema Financiero', 'other_api_key')]:
                output = run(project, 'php', 'artisan', 'api-client:create', client_name, '--no-interaction')
                variables[variable] = json.loads(output)['api_key']
        path = ROOT / 'Bruno' / name / 'environments' / 'Local.bru'
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text('vars {\n' + ''.join(f'  {key}: {value}\n' for key, value in variables.items()) + '}\n')
        path.chmod(0o600)
        postman_dir = LOCAL / 'postman'
        postman_dir.mkdir(exist_ok=True, mode=0o700)
        postman_env = postman_dir / f'{name}.postman_environment.json'
        postman_env.write_text(json.dumps({
            'name': f'{name} - Local privado',
            'values': [{'key': key, 'value': value, 'type': 'secret' if key in
                        {'password', 'client_secret', 'api_key', 'other_api_key', 'expired_token'}
                        else 'default', 'enabled': True} for key, value in variables.items()],
            '_postman_variable_scope': 'environment',
        }, ensure_ascii=False, indent=2) + '\n')
        postman_env.chmod(0o600)
        print(f'{name}: migraciones, datos ficticios y entorno privado preparados.')
    cert = LOCAL / 'localhost.crt'
    key = LOCAL / 'localhost.key'
    if not cert.exists() or not key.exists():
        run(ROOT, 'openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '30', '-keyout', str(key), '-out', str(cert), '-subj', '/CN=localhost', '-addext', 'subjectAltName=DNS:localhost,IP:127.0.0.1')
        key.chmod(0o600)
    print('Listo. Inicie python3 scripts/serve.py. Bruno: entorno Local; Postman: importe el entorno privado desde .local/postman/.')


if __name__ == '__main__':
    main()
