# Pruebas con Bruno

Cada subcarpeta es una colección independiente con su `bruno.json`, solicitudes `.bru`, scripts de captura de variables y pruebas Chai. No es necesario importar Postman.

## VS Code

1. Prepare el laboratorio con `python3 scripts/setup.py` e inicie `python3 scripts/serve.py` desde la raíz.
2. Abra este repositorio en VS Code e instale la extensión oficial de Bruno si aún no está disponible.
3. En la barra lateral Bruno, utilice **Open Collection** y abra `Bruno/Sanctum`, luego las otras cuatro carpetas de la misma forma.
4. Seleccione el entorno **Local** generado por el preparador. `Ejemplo` solo contiene marcadores y no permite autenticar.
5. Configure como CA personalizada el certificado `.local/localhost.crt` en los ajustes de certificados de Bruno. Mantenga activada la verificación TLS.
6. Ejecute la colección completa en orden numérico. También puede abrir cada `.bru` en la interfaz gráfica y revisar sus encabezados, cuerpo, respuesta y pruebas.
7. Revise la pestaña de pruebas y los casos de revocación o scope insuficiente al final de cada colección.

La extensión ofrece colecciones, entornos, autenticación, scripts y ejecución de pruebas: [repositorio oficial de Bruno para VS Code](https://github.com/usebruno/bruno-vscode). La configuración de la CA se explica en [la guía oficial de certificados](https://blog.usebruno.com/ca-client-certificates-bruno).

## CLI reproducible

```bash
npm ci --ignore-scripts
npm run test:bruno
```

El ejecutor usa la CA local explícitamente, sin desactivar TLS, y produce reportes sin cuerpos ni encabezados. Una colección individual puede ejecutarse desde su propia carpeta:

```bash
../../node_modules/.bin/bru run --env Local --cacert ../../.local/localhost.crt --noproxy
```

No publique una salida con tokens o credenciales: para evidencias utilice `npm run test:bruno`, que elimina esos datos. Consulte [Bruno CLI](https://docs.usebruno.com/bru-cli/overview).

## Variables y secuencia

| Variable | Origen | Uso |
| --- | --- | --- |
| `base_url` | Entorno Local | URL HTTPS del proyecto |
| `email`, `password` | Preparador y seeder | Usuario ficticio del laboratorio |
| `client_id`, `client_secret` | Cliente administrativo Passport | Client Credentials |
| `api_key`, `other_api_key` | Comando administrativo API Key | Dos aplicaciones independientes |
| `expired_token` | Preparador local | Token firmado correctamente, ya expirado |
| `token`, `second_token`, `limited_token`, `refreshed_token` | Scripts de respuesta | Credenciales temporales de la ejecución |
| `run_id`, `student_id`, `created_id` | Scripts | Evitar duplicados entre ejecuciones y comprobar persistencia |

Los JWT expirados se firman localmente sin exponer una ruta que emita tokens arbitrarios. Passport tiene un token de prueba almacenado y firmado con sus claves locales; el caso demuestra que la firma válida no sustituye la validación de expiración. Los casos alterados cambian un carácter del payload o de la firma.

El archivo `Local.bru` contiene secretos de laboratorio y está excluido de Git y del ZIP. Se conserva un entorno `Ejemplo.bru` sin secretos. Para repetir API Key, regenere sus claves con el preparador, porque el logout desactiva la clave actual. Ningún caso negativo envía contraseñas por HTTP: la comprobación de HTTPS se hace sin credenciales.
