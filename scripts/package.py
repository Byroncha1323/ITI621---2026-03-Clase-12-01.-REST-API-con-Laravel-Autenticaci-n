#!/usr/bin/env python3
"""Empaqueta exclusivamente los archivos de entrega sin secretos ni dependencias."""
from pathlib import Path
import subprocess
import zipfile

ROOT = Path(__file__).resolve().parents[1]
files = subprocess.run(['git', 'ls-files', '--cached', '--others', '--exclude-standard', '-z'], cwd=ROOT, capture_output=True, check=True).stdout.decode().split('\0')
archive = ROOT / 'Entrega.zip'
blocked = {'vendor', 'node_modules', '.git', '.local', '.agents', '.codex', '.aws', '__pycache__'}
with zipfile.ZipFile(archive, 'w', zipfile.ZIP_DEFLATED) as output:
    for relative in sorted(set(files)):
        path = ROOT / relative
        if not relative or not path.is_file() or path == archive:
            continue
        if any(part in blocked for part in path.relative_to(ROOT).parts):
            continue
        if path.name in ['.env', 'Local.bru'] or path.suffix in ['.key', '.sqlite', '.log']:
            continue
        output.write(path, 'Entrega/' + relative)
print(f'{archive.name}: {archive.stat().st_size:,} bytes; sin vendor, node_modules, .env, Local.bru, bases ni claves privadas.')
