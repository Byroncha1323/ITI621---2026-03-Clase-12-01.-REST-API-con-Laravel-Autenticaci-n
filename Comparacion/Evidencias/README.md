# Evidencias de ejecución

Las pruebas de Bruno se ejecutaron contra las cinco aplicaciones reales por HTTPS, con verificación del certificado local. Se conservaron las respuestas HTTP, tiempos, nombres de casos y resultados de las aserciones. Se omitieron cuerpos y encabezados para no publicar credenciales ni tokens. El caso deliberado de JWT en query string tiene su valor oculto.

## Resultados

| Proyecto | Pruebas Laravel | Solicitudes Bruno | Aserciones Bruno |
| --- | ---: | ---: | ---: |
| Sanctum | 25/25 | 29/29 | 53/53 |
| JWT | 26/26 | 34/34 | 64/64 |
| Passport | 25/25 | 33/33 | 61/61 |
| API Key | 26/26 | 27/27 | 51/51 |
| HTTP Basic | 28/28 | 29/29 | 59/59 |
| **Total** | **130/130** | **152/152** | **288/288** |

Los 401, 403, 400, 404 y 422 esperados son casos correctos, porque demuestran el rechazo de solicitudes indebidas. Las pruebas Laravel incluyen 429 para el límite de API Key.

## Postman y capturas visuales

Las cinco colecciones de Postman se ejecutaron también con Newman 6.2.1 sobre HTTPS y validación de la CA local. Los JSON `Postman/*-postman.json` contienen únicamente método, URL sin query string, estado HTTP y resultados de aserciones. Las credenciales, encabezados y cuerpos se excluyen antes de persistir los reportes.

| Proyecto | Solicitudes Postman | Aserciones correctas | Fallos |
| --- | ---: | ---: | ---: |
| Sanctum | 29 | 52/52 | 0 |
| JWT | 34 | 63/63 | 0 |
| Passport | 33 | 60/60 | 0 |
| API Key | 27 | 50/50 | 0 |
| HTTP Basic | 29 | 58/58 | 0 |
| **Total** | **152** | **283/283** | **0** |

El [índice de capturas](Capturas/README.md) enlaza 22 imágenes PNG y sus páginas HTML sin dependencias externas. Muestran todos los casos, incluidos expiración, revocación, scope insuficiente y errores Basic. Son capturas de navegador de reportes Postman/Newman, no de la interfaz de Postman. Se mantiene esa identificación explícita para permitir verificar la procedencia.

## Organización de archivos

| Carpeta o archivo | Contenido |
| --- | --- |
| [Laravel/](Laravel/) | Resultados `*-phpunit.txt` y resumen de pruebas Laravel. |
| [Bruno/](Bruno/) | Reportes HTML, JSON, XML y TXT de las cinco colecciones; resumen Bruno. |
| [Postman/](Postman/) | Reportes `*-postman.json` y `resumen-postman.json`, sin credenciales. |
| [Rutas/](Rutas/) | Inventarios JSON de las rutas de cada API. |
| [Capturas/](Capturas/README.md) | 22 imágenes PNG, páginas HTML sin conexión e índice. |
| [Historico/](Historico/) | PDF previo de Passport aportado por el equipo, separado de los resultados actuales. |
| [resumen.json](resumen.json) | Resultado de la ejecución conjunta de PHPUnit y Bruno. |

Las evidencias incluyen Bruno CLI y Postman/Newman, identificados por separado. Las capturas PNG provienen de reportes Postman/Newman renderizados en Chrome. El PDF previo se conserva en `Historico/EvidenciasProyecto_03.pdf`. Para ejecutar las colecciones desde la interfaz siga [la guía de Bruno](../../Bruno/README.md) o [la guía de Postman](../../Postman/README.md).

## Casos del enunciado

| Requisito | Evidencia verificable |
| --- | --- |
| Sanctum: login correcto e incorrecto, me, ausencia e invalidez | [Bruno/Sanctum.html](Bruno/Sanctum.html), casos 01–14 |
| Sanctum: dos tokens, revocación de uno e independencia del otro | Segundo token, revocar actual, token revocado y segundo activo |
| JWT: identidad, claims, expiración y validación criptográfica | [Bruno/JWT.html](Bruno/JWT.html) y [AcademicApiTest.php](../../Proyecto-02-JWT/tests/Feature/AcademicApiTest.php) |
| JWT: payload alterado, firma inválida, expirado, encabezado omitido | Casos de firma/payload, expirado y rutas sin credenciales |
| JWT: renovación, blacklist y logout | Renovar JWT, anterior invalidado, nuevo válido, logout y revocado |
| Passport: cliente, obtención y uso del token | [Bruno/Passport.html](Bruno/Passport.html), obtener token Biblioteca y recursos académicos |
| Passport: scope insuficiente y suficiente | 403 en estudiantes y 200 en materias con token limitado |
| Passport: token expirado o inválido, revocación | OAuth firmado pero expirado, credencial inválida y OAuth revocado |
| API Key: clave válida, ausente, incorrecta y otra aplicación | [Bruno/API-Key.html](Bruno/API-Key.html), materias, rutas sin clave y Sistema Financiero |
| API Key: desactivación y ruta pública | Desactivar clave actual, clave desactivada y estado público |
| API Key: hash, uso, administración y rate limiting | Pruebas de Laravel del proyecto API Key |
| Basic: identidad válida, contraseña incorrecta, ausencia y malformación | [Bruno/Basic-Auth.html](Bruno/Basic-Auth.html), login equivalente, me y casos malformados |
| Basic: desafío, hashing y logout sin sesión | Aserciones del desafío y prueba Laravel de cambio de contraseña |
| Todos: estudiantes, detalle, creación, materias y matrículas | Colecciones respectivas, casos académicos y persistencia |
| Todos: validación, unicidad, 404 y JSON mal formado | Casos de estudiante duplicado, inválido, inexistente y JSON |
| Todos: HTTPS obligatorio | Último caso de cada colección; sin enviar credenciales por HTTP |

## Reproducción

```bash
npm ci --ignore-scripts
python3 scripts/setup.py
```

En otra terminal mantenga activo `python3 scripts/serve.py`; después ejecute `npm test`. Este comando ejecuta PHPUnit, Bruno y Postman/Newman; antes de la fase Postman prepara credenciales nuevas porque Bruno desactiva la primera API Key. Para regenerar las capturas PNG ejecute `python3 scripts/capture-evidence.py` (requiere Chrome/Chromium). El preparador usa únicamente el entorno local y no borra las bases. Para repetir la colección API Key, genere claves nuevas con el preparador porque la ejecución anterior desactiva la primera. Los reportes se sobrescriben con los resultados de la nueva ejecución.
