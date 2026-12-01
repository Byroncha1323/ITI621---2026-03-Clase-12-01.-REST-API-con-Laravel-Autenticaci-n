#!/usr/bin/env python3
"""Renderiza reportes Postman/Newman reales y captura sus páginas con Chrome."""
import argparse
from datetime import datetime
from html import escape
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parents[1]
REPORTS = ROOT / 'Comparacion/Evidencias'
CAPTURES = REPORTS / 'Capturas'
NAMES = ['Sanctum', 'JWT', 'Passport', 'API-Key', 'Basic-Auth']
STYLE = '''
*{box-sizing:border-box}body{margin:0;background:#edf2f7;color:#172b42;font:16px Arial,sans-serif}
main{width:1360px;margin:24px auto;background:white;padding:30px 36px;border:1px solid #cad5df;border-radius:12px}
h1{margin:6px 0 12px;font-size:30px}h2{font-size:18px;margin:0 0 8px}p{line-height:1.45;margin:8px 0}
.meta{color:#40566c;font-size:14px}.totals{background:#eef7f4;border-left:5px solid #168163;padding:14px;margin:18px 0}
article{padding:14px 0;border-bottom:1px solid #dbe3ec;break-inside:avoid}.row{display:flex;gap:18px;align-items:baseline;justify-content:space-between}
.code{font-weight:bold;white-space:nowrap;color:#17684f}code{font:14px monospace;word-break:break-all}.tests{font-size:14px;line-height:1.6;margin:7px 0 0;color:#215a48}
footer{font-size:13px;color:#40566c;margin-top:16px}a{color:#205c9a}
'''


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--render-only', action='store_true')
    args = parser.parse_args()
    CAPTURES.mkdir(exist_ok=True)
    pages = []
    index = ['# Capturas de pruebas Postman/Newman', '',
             'Capturas de navegador de reportes generados a partir de ejecuciones reales de las colecciones Postman con Newman. No son capturas de la interfaz de Postman. Cada página muestra método, URL sin secretos, estado HTTP y aserciones. Los casos negativos pasan cuando devuelven el rechazo esperado.', '',
             'Los JSON originales saneados están en la carpeta hermana Postman/; las páginas HTML funcionan sin conexión ni dependencias externas. Las credenciales, encabezados, cuerpos y query strings se excluyen del reporte.', '']
    for name in NAMES:
        source = REPORTS / 'Postman' / f'{name}-postman.json'
        data = json.loads(source.read_text())
        if data['failures'] or any(e['request_error'] for e in data['executions']):
            raise SystemExit(f'{name}: hay fallos; revise el reporte antes de capturar la entrega.')
        rows = data['executions']
        total_pages = (len(rows) + 7) // 8
        executed = datetime.fromisoformat(data['executed_at_utc'].replace('Z', '+00:00')).astimezone(ZoneInfo('America/Costa_Rica')).strftime('%d/%m/%Y %H:%M:%S UTC−06:00')
        index += [f'## {name}', '', f'{len(rows)} solicitudes; {data["assertions_passed"]}/{data["assertions"]} aserciones correctas.', '']
        for offset in range(0, len(rows), 8):
            number = offset // 8 + 1
            stem = f'{name}-postman-{number:02}'
            cards = []
            for position, row in enumerate(rows[offset:offset+8], offset+1):
                tests = ' · '.join(('✓ ' if test['passed'] else '✗ ') + escape(test['name']) for test in row['tests'])
                cards.append(f'<article><div class="row"><h2>{position:02}. {escape(row["name"])}</h2><span class="code">HTTP {row["code"]} · {row["time_ms"]} ms</span></div><code>{escape(row["method"])} {escape(row["url"])}</code><p class="tests">{tests}</p></article>')
            page = CAPTURES / (stem + '.html')
            page.write_text(f'''<!doctype html><html lang="es"><meta charset="utf-8"><title>{escape(name)} — Evidencias Postman/Newman</title><style>{STYLE}</style><main>
<p class="meta">TALLER ITI-621 · EVIDENCIA DE EJECUCIÓN · PÁGINA {number}/{total_pages}</p>
<h1>{escape(name)} · Colección Postman</h1><p class="meta">Ejecutor: {escape(data['tool'])} · HTTPS con CA local verificada<br>Fecha de ejecución: {executed}</p>
<div class="totals"><strong>{data['requests']} solicitudes · {data['assertions_passed']}/{data['assertions']} aserciones correctas · {data['failures']} fallos</strong><br>Los 4xx esperados demuestran el rechazo correcto de solicitudes indebidas.</div>
{''.join(cards)}<footer>Fuente: <a href="../Postman/{source.name}">{source.name}</a>. Reporte renderizado de resultados reales; no representa la interfaz de Postman.<br>Credenciales, encabezados, cuerpos y query strings excluidos para compartir la evidencia.</footer></main></html>''')
            pages.append(page)
            index.append(f'- Casos {offset+1}–{min(offset+8,len(rows))}: [captura PNG]({stem}.png) · [reporte HTML]({stem}.html).')
        index.append('')
    (CAPTURES / 'README.md').write_text('\n'.join(index).rstrip() + '\n')
    if args.render_only:
        print(f'{len(pages)} páginas HTML generadas a partir de resultados reales.')
        return
    chrome = shutil.which('google-chrome') or shutil.which('chromium')
    if not chrome:
        raise SystemExit('Chrome/Chromium es necesario para generar las capturas PNG.')
    with tempfile.TemporaryDirectory(prefix='taller-chrome-') as profile:
        for page in pages:
            target = page.with_suffix('.png')
            result = subprocess.run([chrome, '--headless', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage',
                '--hide-scrollbars', f'--user-data-dir={profile}', '--window-size=1440,1400', '--timeout=15000',
                '--virtual-time-budget=500', f'--screenshot={target}', page.as_uri()], capture_output=True, timeout=30)
            if result.returncode or not target.exists():
                raise SystemExit(f'No se pudo capturar {page.name}.')
            print(target.name, flush=True)
    print(f'{len(pages)} capturas PNG generadas.')


if __name__ == '__main__':
    main()
