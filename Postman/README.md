# Pruebas del taller con Postman

Las cinco colecciones v2.1 contienen las 152 solicitudes del laboratorio, organizadas en carpetas y con aserciones y captura automática de tokens. Ejecute cada colección completa, en el orden entregado; las carpetas mantienen las dependencias entre solicitudes.

## Preparar e importar

1. Desde la raíz del repositorio ejecute `npm ci --ignore-scripts` y `python3 scripts/setup.py`.
2. En otra terminal mantenga activo `python3 scripts/serve.py`.
3. En Postman de escritorio, use **Import** para importar las cinco colecciones `Postman/*.postman_collection.json`.
4. Importe los cinco entornos privados generados en `.local/postman/*.postman_environment.json`. Seleccione el entorno correspondiente a la colección, por ejemplo **JWT - Local privado**. Estos archivos contienen credenciales ficticias locales; no los publique ni sincronice con espacios compartidos.
5. Configure el certificado `.local/localhost.crt` como certificado CA en **Settings → Certificates**, habilitando los certificados CA personalizados. Mantenga activada la verificación SSL. Si usa Postman web, use Desktop Agent para acceder a localhost; la opción reproducible recomendada es Postman de escritorio.
6. Abra **Run collection**, seleccione todas las carpetas en su orden original y ejecute una iteración. Revise los resultados de cada prueba, incluidas las solicitudes negativas.

## Variables

| Variable | Origen y propósito |
| --- | --- |
| `base_url` | URL HTTPS local, puertos 8441–8445 |
| `email`, `password` | Usuario ficticio y contraseña local generada por el preparador |
| `client_id`, `client_secret` | Cliente OAuth Sistema de Biblioteca creado administrativamente |
| `api_key`, `other_api_key` | Dos aplicaciones distintas, registradas por consola |
| `expired_token` | JWT u OAuth firmado con las claves del laboratorio y ya expirado |
| `token`, `second_token`, `limited_token`, `refreshed_token` | Variables de colección capturadas de respuestas de autenticación |
| `run_id`, `student_id`, `created_id` | Identificador único de ejecución e IDs capturados por los scripts |

Las credenciales iniciales se toman del entorno; las variables temporales se guardan en la colección. No cree variables de entorno con los nombres de tokens temporales, porque ocultarían los valores capturados por los scripts. Los scripts iniciales generan `run_id` para evitar colisiones al repetir la creación de estudiantes.

`Entornos/` contiene cinco plantillas públicas sin secretos. Se pueden importar como referencia y completar localmente, pero para las pruebas de expiración utilice el entorno privado generado: dejar `expired_token` vacío solo demostraría credencial inválida, no expiración de un token firmado.

El preparador genera los tokens expirados localmente; no publica endpoints que permitan fabricar tokens. No es necesario esperar una hora para comprobar la expiración. Nunca coloque las claves de firma dentro de Postman.

## Repetir las pruebas

La colección API Key desactiva la clave principal al finalizar. Ejecute otra vez `python3 scripts/setup.py` y vuelva a importar los entornos privados antes de repetirla. El preparador crea consumidores nuevos sin borrar los datos académicos. Las demás colecciones obtienen nuevos tokens al comenzar.

Los resultados esperados incluyen 200/201, 400 (JSON mal formado), 401 (credencial ausente, inválida, expirada o revocada), 403 (scope insuficiente o HTTP sin TLS), 404 y 422. Una prueba negativa pasa si devuelve el error esperado. El caso de transporte HTTP no envía credenciales.

## Evidencias y entrega

Guarde las capturas con el nombre del caso, método/ruta, código HTTP y resultado de las pruebas visibles. Oculte contraseñas, secretos y tokens antes de compartirlas. Las evidencias automáticas y sus capturas de reportes están en `Comparacion/Evidencias`; indican expresamente que proceden de Postman/Newman o de Bruno CLI, según el reporte; no se presentan como capturas de la interfaz de Postman.

Para regenerar los reportes de solicitudes equivalentes use `npm test` con los servidores activos. Los resultados de Postman no se atribuyen a Bruno ni viceversa.

Para ejecutar únicamente Postman con Newman use `npm run test:postman`: prepara credenciales nuevas y ejecuta las cinco colecciones con verificación TLS. Guarda solo nombres de casos, método, URL sin query string, estados HTTP y resultados de aserciones en `Comparacion/Evidencias/Postman/*-postman.json`; no guarda respuestas, encabezados ni credenciales. `npm test` ejecuta las tres fases: Laravel, Bruno y Postman/Newman. Para generar las capturas de esos reportes ejecute después `python3 scripts/capture-evidence.py` con Chrome/Chromium instalado. El ZIP incluye las colecciones y las plantillas vacías; excluye `.local/`, los entornos privados y las claves. Para empaquetar ejecute `python3 scripts/package.py`.
