#!/usr/bin/env python3
"""Ejecuta PHPUnit y Bruno, conservando únicamente evidencias sin secretos."""
import argparse
from datetime import datetime, timezone
import json
from pathlib import Path
import re
import shutil
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
REPORTS = ROOT / 'Comparacion/Evidencias'
NAMES = ['Sanctum', 'JWT', 'Passport', 'API-Key', 'Basic-Auth']


def redact(text):
    redacted = re.sub(r'([?&]token=)[^\s"<\\]+', r'\1[REDACTADO]', text)
    return '\n'.join(line.rstrip() for line in redacted.splitlines()) + '\n'


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--php-only', action='store_true')
    parser.add_argument('--bruno-only', action='store_true')
    args = parser.parse_args()
    REPORTS.mkdir(parents=True, exist_ok=True)
    for folder in ['Laravel', 'Bruno']:
        (REPORTS / folder).mkdir(exist_ok=True)
    summary = {'fecha_utc': datetime.now(timezone.utc).isoformat(), 'phpunit': [], 'bruno': []}
    failed = False
    if not args.bruno_only:
        for project, name in zip(sorted(ROOT.glob('Proyecto-*')), NAMES):
            result = subprocess.run(['php', 'artisan', 'test', '--compact'], cwd=project, capture_output=True, text=True)
            output = result.stdout + result.stderr
            (REPORTS / 'Laravel' / f'{name}-phpunit.txt').write_text(output)
            # Pao proporciona JSON cuando está instalado; mantener el resultado original.
            try:
                data = json.loads(result.stdout)
            except json.JSONDecodeError:
                data = {'salida': output}
            summary['phpunit'].append({'proyecto': name, 'exit_code': result.returncode, 'resultado': data})
            print(f'PHPUnit {name}: {"OK" if result.returncode == 0 else "FALLO"}', flush=True)
            failed |= result.returncode != 0
    if not args.php_only:
        bru = ROOT / 'node_modules/.bin/bru'
        executable = str(bru) if bru.exists() else shutil.which('bru')
        if not executable:
            raise SystemExit('Instale Bruno CLI con npm ci --ignore-scripts en la raíz.')
        for name in NAMES:
            report = REPORTS / 'Bruno' / name
            command = [executable, 'run', '--env', 'Local', '--cacert', str(ROOT / '.local/localhost.crt'), '--noproxy',
                       '--reporter-json', str(report.with_suffix('.json')), '--reporter-html', str(report.with_suffix('.html')),
                       '--reporter-junit', str(report.with_suffix('.xml')), '--reporter-skip-all-headers', '--reporter-skip-body']
            result = subprocess.run(command, cwd=ROOT / 'Bruno' / name, capture_output=True, text=True)
            output = redact(result.stdout + result.stderr)
            (REPORTS / 'Bruno' / f'{name}-bruno.txt').write_text(output)
            for extension in ['.json', '.html', '.xml']:
                path = report.with_suffix(extension)
                if path.exists():
                    path.write_text(redact(path.read_text()))
            data = json.loads(report.with_suffix('.json').read_text())
            rows = [row for iteration in data for row in iteration['results']]
            tests = [test for row in rows for test in row['testResults']]
            counts = {'proyecto': name, 'exit_code': result.returncode, 'solicitudes': len(rows),
                      'solicitudes_correctas': sum(row['status'] == 'pass' for row in rows),
                      'pruebas': len(tests), 'pruebas_correctas': sum(test['status'] == 'pass' for test in tests)}
            summary['bruno'].append(counts)
            print('Bruno ' + name + ': ' + str(counts['solicitudes_correctas']) + '/' + str(len(rows)) + ' solicitudes; ' + str(counts['pruebas_correctas']) + '/' + str(len(tests)) + ' pruebas.', flush=True)
            if result.returncode:
                print(output[-6000:], flush=True)
            failed |= result.returncode != 0
    path = (REPORTS / 'Laravel' / 'resumen-phpunit.json' if args.php_only else
            REPORTS / 'Bruno' / 'resumen-bruno.json' if args.bruno_only else REPORTS / 'resumen.json')
    path.write_text(json.dumps(summary, ensure_ascii=False, indent=2) + '\n')
    return int(failed)


if __name__ == '__main__':
    sys.exit(main())
