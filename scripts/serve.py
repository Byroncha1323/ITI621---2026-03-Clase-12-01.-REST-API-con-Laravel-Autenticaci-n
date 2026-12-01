#!/usr/bin/env python3
"""Servidores de laboratorio: TLS local → PHP en loopback, sin registrar credenciales."""
import http.client
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
import signal
import ssl
import subprocess
import threading
import time

ROOT = Path(__file__).resolve().parents[1]


def handler_for(port):
    class Proxy(BaseHTTPRequestHandler):
        protocol_version = 'HTTP/1.1'

        def do_GET(self):
            connection = http.client.HTTPConnection('127.0.0.1', port, timeout=30)
            body = self.rfile.read(int(self.headers.get('Content-Length', '0')))
            headers = {key: value for key, value in self.headers.items() if key.lower() not in ['connection', 'host', 'x-forwarded-proto', 'forwarded']}
            headers['Host'] = self.headers.get('Host', 'localhost')
            headers['X-Forwarded-Proto'] = 'https'
            try:
                connection.request(self.command, self.path, body=body, headers=headers)
                response = connection.getresponse()
                content = response.read()
                self.send_response(response.status)
                for key, value in response.getheaders():
                    if key.lower() not in ['connection', 'transfer-encoding', 'content-length']:
                        self.send_header(key, value)
                self.send_header('Content-Length', str(len(content)))
                self.end_headers()
                self.wfile.write(content)
            finally:
                connection.close()

        do_POST = do_GET
        do_OPTIONS = do_GET
        do_PUT = do_GET
        do_DELETE = do_GET

        def log_message(self, *args):
            pass
    return Proxy


def main():
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(ROOT / '.local/localhost.crt', ROOT / '.local/localhost.key')
    processes, servers, logs = [], [], []
    stop = threading.Event()
    signal.signal(signal.SIGTERM, lambda *_: stop.set())
    signal.signal(signal.SIGINT, lambda *_: stop.set())
    try:
        for i, project in enumerate(sorted(ROOT.glob('Proyecto-*')), 1):
            log = open(ROOT / '.local' / f'php-{i}.log', 'a')
            logs.append(log)
            processes.append(subprocess.Popen(['php', '-S', f'127.0.0.1:{8000+i}', '-t', 'public', 'public/index.php'], cwd=project, stdout=log, stderr=log))
            server = ThreadingHTTPServer(('127.0.0.1', 8440+i), handler_for(8000+i))
            server.socket = context.wrap_socket(server.socket, server_side=True)
            servers.append(server)
            threading.Thread(target=server.serve_forever, daemon=True).start()
            print(f'{project.name}: https://localhost:{8440+i}', flush=True)
        while not stop.wait(1):
            if any(process.poll() is not None for process in processes):
                raise RuntimeError('Un servidor PHP se detuvo; revise .local/php-*.log.')
    finally:
        for server in servers:
            server.shutdown()
            server.server_close()
        for process in processes:
            process.terminate()
            process.wait()
        for log in logs:
            log.close()


if __name__ == '__main__':
    main()
