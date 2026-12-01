# Taller de autenticación de APIs REST con Laravel 13

**Curso:** Tecnologías y Sistemas Web III (ITI-621). **Unidad V:** Seguridad y control en los servicios web.

Este README reúne qué hace el trabajo, cómo instalarlo, cómo ejecutar y comprobar los cinco proyectos, la comparación de mecanismos y las doce preguntas de análisis con sus respuestas.

## Contenido

- [Qué hace el proyecto](#qué-hace-el-proyecto)
- [Organización del trabajo](#organización-del-trabajo)
- [Requisitos](#requisitos)
- [Instalación desde cero](#instalación-desde-cero)
- [Iniciar y detener las APIs](#iniciar-y-detener-las-apis)
- [Ejecutar todas las pruebas](#ejecutar-todas-las-pruebas)
- [Probar desde Postman](#probar-desde-postman)
- [Probar desde Bruno o VS Code](#probar-desde-bruno-o-vs-code)
- [Rutas, solicitudes y respuestas](#rutas-solicitudes-y-respuestas)
- [Cómo funciona y se prueba cada mecanismo](#cómo-funciona-y-se-prueba-cada-mecanismo)
- [Consultar y regenerar evidencias](#consultar-y-regenerar-evidencias)
- [Solución de problemas](#solución-de-problemas)
- [Tabla comparativa](#tabla-comparativa)
- [Las doce preguntas y sus respuestas](#respuestas-a-las-doce-preguntas-del-enunciado)
- [Conclusión](#conclusión)
- [Preparar la entrega](#preparar-la-entrega)

## Qué hace el proyecto

El trabajo implementa **cinco APIs REST independientes de gestión académica**. Todas permiten consultar estudiantes, ver el detalle de un estudiante, registrar estudiantes, consultar materias y consultar matrículas. Cada una utiliza un mecanismo diferente de autenticación para demostrar cómo se identifica al consumidor, cómo se protegen las rutas y cómo se retira su acceso.

| Proyecto | Qué demuestra |
| --- | --- |
| Sanctum | Un usuario inicia sesión y obtiene un token personal; puede revocar ese token sin cerrar sus otras sesiones. |
| JWT | Un usuario obtiene un token firmado con identidad y expiración; se comprueban firma, vigencia, renovación y revocación. |
| Passport | El Sistema de Biblioteca obtiene un token OAuth 2.0 como aplicación; los scopes determinan qué recursos puede utilizar. |
| API Key | Una aplicación presenta su clave en `X-API-Key`; se verifica su estado, se registra su uso y se limita su número de solicitudes. |
| HTTP Basic | Un usuario presenta correo y contraseña en cada solicitud; el servidor verifica el hash de la contraseña. |

Es un laboratorio de APIs que devuelve JSON. Las pruebas se realizan con Postman, Bruno o los comandos incluidos. El alcance académico incluye las operaciones del taller; no incluye un CRUD completo para todas las entidades.

Cada proyecto tiene sus propias dependencias PHP, configuración y base SQLite. Los modelos son `User`, `Estudiante`, `Materia` y `Matricula`: cada matrícula pertenece a un estudiante y a una materia. Los seeders incluyen dos usuarios, tres estudiantes, tres materias y tres matrículas ficticias por aplicación. Las pruebas que crean estudiantes agregan registros a las bases locales; las pruebas Laravel usan una base separada en memoria.

## Organización del trabajo

| Proyecto | Carpeta y documentación individual | Responsable original |
| --- | --- | --- |
| Sanctum | [Proyecto-01-Sanctum](Proyecto-01-Sanctum/README.md) | Byron Chacón |
| JWT | [Proyecto-02-JWT](Proyecto-02-JWT/README.md) | Darlyn Cambronero |
| Passport | [Proyecto-03-Passport](Proyecto-03-Passport/README.md) | Sebastián Benavides |
| API Key | [Proyecto-04-API-Key](Proyecto-04-API-Key/README.md) | Fabricio Vega |
| HTTP Basic y comparación | [Proyecto-05-Basic-Auth](Proyecto-05-Basic-Auth/README.md) | Yeferson González |

Los nombres lógicos del enunciado son `api-academica-sanctum`, `api-academica-jwt`, `api-academica-passport`, `api-academica-apikey` y `api-academica-basic`. Se conservan las carpetas originales del equipo.

| Carpeta | Contenido |
| --- | --- |
| `Proyecto-*/` | Código Laravel, rutas, modelos, migraciones, seeders, UserFactory y pruebas de cada API. |
| `Postman/` | Cinco colecciones con solicitudes, scripts y aserciones; plantillas de entorno sin secretos. |
| `Bruno/` | Cinco colecciones nativas `.bru`, utilizables en Bruno y su extensión de VS Code. |
| `scripts/` | Preparación, servidores HTTPS, verificación, capturas y empaquetado. |
| `Comparacion/` | Comparación, respuestas, matriz de cumplimiento y evidencias. |
| `.local/` | Certificado, clave TLS y entornos privados generados en su equipo; se excluye de la entrega. |

### Estructura del repositorio

```text
.
├── README.md
├── Proyecto-01-Sanctum/
├── Proyecto-02-JWT/
├── Proyecto-03-Passport/
├── Proyecto-04-API-Key/
├── Proyecto-05-Basic-Auth/
├── Postman/
│   ├── Entornos/                 # Plantillas sin secretos
│   └── *.postman_collection.json
├── Bruno/                        # Una colección por mecanismo
├── Comparacion/
│   ├── Comparacion-mecanismos.md
│   ├── Cumplimiento.md
│   └── Evidencias/
│       ├── README.md
│       ├── Laravel/              # Resultados PHPUnit
│       ├── Bruno/                # HTML, JSON, XML y consola
│       ├── Postman/              # Resultados Newman sin secretos
│       ├── Rutas/                # Inventarios de endpoints
│       ├── Capturas/             # PNG, HTML e índice
│       ├── Historico/            # Evidencias previas del equipo
│       └── resumen.json
├── scripts/
├── package.json
└── package-lock.json
```

Las dependencias y los archivos privados que genera la instalación permanecen en el equipo local y están excluidos de Git.

## Requisitos

Los comandos de esta guía usan una terminal Bash en Linux. En Windows puede utilizar un entorno WSL con estas herramientas instaladas.

- PHP 8.3 o superior. La ejecución registrada utilizó PHP 8.5.12 y Laravel 13.44.1.
- Composer 2 y extensiones PHP PDO SQLite, OpenSSL, mbstring, XML, curl y sodium.
- Python 3.10 o superior y ejecutable `openssl`.
- Node.js 22 o superior y npm. `npm ci` instala Bruno CLI 4.4.0 y Newman 6.2.1 desde el archivo de bloqueo.
- Conexión a Internet para descargar dependencias en la primera instalación.
- Puertos locales 8001–8005 y 8441–8445 disponibles.
- Postman o Bruno si desea ejecutar las solicitudes desde una interfaz gráfica.
- Chrome o Chromium solo si desea regenerar las capturas PNG; las APIs y las pruebas por consola funcionan sin ese navegador.
- Git si va a generar nuevamente el ZIP con `scripts/package.py` desde el repositorio.

Puede comprobar las herramientas con:

```bash
php --version
php -m
composer --version
python3 --version
node --version
npm --version
openssl version
```

## Instalación desde cero

**1. Abra la carpeta raíz.** Clone el repositorio o extraiga `Entrega.zip`. Si utiliza el ZIP, entre a `Entrega/`. Debe estar en la carpeta que contiene este README, `package.json`, `scripts/` y las cinco carpetas `Proyecto-*`.

**2. Instale las herramientas de pruebas y prepare las aplicaciones.** Ejecute desde esa raíz:

```bash
npm ci --ignore-scripts
python3 scripts/setup.py
```

El preparador realiza lo siguiente:

1. Ejecuta `composer install` en cada aplicación si falta `vendor/autoload.php`.
2. Crea los `.env` a partir de `.env.example` cuando no existen y genera `APP_KEY`, una contraseña ficticia y el secreto JWT cuando hacen falta.
3. Crea las bases SQLite, aplica migraciones y ejecuta seeders sin borrar las bases existentes.
4. Prepara las claves de Passport si faltan y registra un cliente OAuth llamado Sistema de Biblioteca.
5. Registra dos aplicaciones con API Keys distintas: Portal de Becas y Sistema Financiero.
6. Genera tokens JWT y OAuth ya expirados para probar la expiración sin esperar una hora.
7. Escribe los entornos privados de Bruno y de Postman.
8. Genera un certificado local para `localhost` y `127.0.0.1`, válido por 30 días, si no existe.

El preparador admite `APP_ENV=local` y `DB_CONNECTION=sqlite`. Conserva los valores de `.env` existentes; si usted define `DEMO_USER_PASSWORD`, debe tener al menos 12 caracteres. Cada nueva preparación registra nuevos clientes de integración y sobrescribe los entornos privados; conserve solo localmente esos archivos.

**3. Ubique las credenciales de prueba.** El correo de ejemplo es `ana.morales@institucion.edu.cr`; la contraseña se genera en su equipo y puede ser distinta por proyecto. Para probar las APIs use el entorno correspondiente:

| Herramienta | Archivo generado con credenciales locales |
| --- | --- |
| Postman | `.local/postman/Sanctum.postman_environment.json` y sus equivalentes JWT, Passport, API-Key y Basic-Auth. |
| Bruno | `Bruno/<mecanismo>/environments/Local.bru`. |

Las plantillas públicas de `Postman/Entornos/` y los entornos `Ejemplo` de Bruno están vacíos o contienen marcadores: sirven como referencia y deben completarse antes de autenticar. No se necesita editar credenciales dentro del código ni ejecutar npm/Vite dentro de cada aplicación para consumir estas APIs.

## Iniciar y detener las APIs

Abra una **primera terminal** en la raíz y ejecute:

```bash
python3 scripts/serve.py
```

Mantenga esa terminal abierta mientras prueba. El comando inicia los cinco servidores PHP internos y un proxy HTTPS por aplicación.

| Proyecto | Base URL para Postman o Bruno | Backend interno |
| --- | --- | --- |
| Sanctum | `https://localhost:8441` | `127.0.0.1:8001` |
| JWT | `https://localhost:8442` | `127.0.0.1:8002` |
| Passport | `https://localhost:8443` | `127.0.0.1:8003` |
| API Key | `https://localhost:8444` | `127.0.0.1:8004` |
| HTTP Basic | `https://localhost:8445` | `127.0.0.1:8005` |

Para confirmar que el servidor está disponible, abra una **segunda terminal** en la raíz y ejecute:

```bash
curl --cacert .local/localhost.crt \
  -H 'Accept: application/json' \
  https://localhost:8444/api/status
```

Debe recibir HTTP 200 y `{"status":"online","auth":"X-API-Key"}`. Esta ruta es pública y utiliza HTTPS. Las rutas académicas requieren su credencial correspondiente.

Para detener los servidores iniciados por este comando, presione **Ctrl+C en la primera terminal**. Los puertos internos son parte del proxy local: utilice las URLs HTTPS para enviar credenciales. El middleware rechaza HTTP con 403. El proxy sobrescribe `X-Forwarded-Proto` y Laravel confía ese encabezado exclusivamente en loopback; esta configuración corresponde al laboratorio local.

## Ejecutar todas las pruebas

Con los servidores activos, ejecute desde la segunda terminal:

```bash
npm test
```

Este comando prepara las credenciales locales, ejecuta las pruebas de Laravel, ejecuta las cinco colecciones Bruno y finalmente prepara credenciales nuevas para ejecutar las cinco colecciones Postman con Newman. La segunda preparación es necesaria porque la prueba de API Key desactiva la clave principal. El comando completo puede repetirse.

**Resultado esperado:** el comando termina con código de salida 0 y todos los proyectos aparecen sin fallos. La última verificación registrada obtuvo:

| Fase | Casos o solicitudes | Aserciones |
| --- | ---: | ---: |
| Laravel / PHPUnit | 130 pruebas correctas | Ver reportes individuales. |
| Bruno CLI | 152 solicitudes correctas | 288/288 |
| Postman / Newman | 152 solicitudes ejecutadas, 0 fallos | 283/283 |

Los casos con respuestas 400, 401, 403, 404 o 422 pasan cuando ese es el resultado esperado. Por ejemplo, un token revocado debe recibir 401. Una respuesta 200 para ese caso sería un error.

Para ejecutar únicamente una fase:

| Objetivo | Comandos desde la raíz | ¿Requiere servidores activos? |
| --- | --- | --- |
| Pruebas Laravel de las cinco APIs | `npm run test:php` | No. Usa SQLite en memoria. |
| Colecciones Bruno | Primero `python3 scripts/setup.py`; después `npm run test:bruno`. | Sí. |
| Colecciones Postman con Newman | `npm run test:postman` | Sí. Prepara credenciales automáticamente. |

Para ejecutar las pruebas Laravel de un solo proyecto, por ejemplo Sanctum:

```bash
cd Proyecto-01-Sanctum
php artisan test --compact
cd ..
```

Puede sustituir esa carpeta por cualquiera de las otras cuatro. Las pruebas de base de datos de Laravel utilizan SQLite en memoria y datos exclusivos de prueba.

## Probar desde Postman

1. Si acaba de ejecutar `npm test`, ejecute nuevamente `python3 scripts/setup.py`: la prueba de API Key dejó su clave principal inactiva. Mantenga los servidores abiertos.
2. Abra Postman de escritorio e importe las cinco colecciones `Postman/*.postman_collection.json` mediante **Import**.
3. Importe los cinco entornos de `.local/postman/*.postman_environment.json`. Para cada colección seleccione su entorno, por ejemplo **Passport - Local privado**.
4. En **Settings → Certificates**, configure `.local/localhost.crt` como certificado CA personalizado. Mantenga activada la verificación SSL. Si usa Postman web, necesitará Desktop Agent para acceder a localhost; esta guía utiliza la aplicación de escritorio.
5. Abra **Run collection**, seleccione todas las solicitudes y carpetas en el orden entregado y ejecute una iteración. Los scripts capturan automáticamente los tokens y los IDs necesarios para las solicitudes siguientes.
6. Revise el código HTTP, el cuerpo JSON y los resultados de **Tests**. Use los casos que se describen más abajo para comprobar cada mecanismo.

Cada colección tiene cinco carpetas ordenadas: autenticación o presentación de credenciales; credenciales ausentes e inválidas; recursos académicos y validación; ciclo de vida y pruebas específicas; y transporte HTTPS.

| Variable | Uso y procedencia |
| --- | --- |
| `base_url` | Base HTTPS del proyecto seleccionado. |
| `email`, `password` | Usuario ficticio y contraseña local de esa aplicación. |
| `client_id`, `client_secret` | Credenciales del cliente OAuth Sistema de Biblioteca. |
| `api_key`, `other_api_key` | Claves de dos aplicaciones independientes. |
| `expired_token` | Token firmado correctamente, pero ya expirado, generado durante la preparación. |
| `token`, `second_token`, `limited_token`, `refreshed_token` | Los scripts de respuesta los guardan como variables de colección. |
| `run_id`, `student_id`, `created_id` | Los scripts generan o capturan valores para crear datos únicos y comprobar su persistencia. |

No cree variables de entorno con los nombres de los tokens temporales: ocultarían las variables de colección capturadas por los scripts. Dejar `expired_token` vacío comprobaría una credencial inválida, no la expiración de un token firmado.

**Para repetir API Key:** ejecute `python3 scripts/setup.py` y vuelva a importar el entorno privado actualizado antes de ejecutar la colección. Esto también genera nuevas credenciales de integración para Passport. Las demás colecciones obtienen sus tokens al comenzar. Los entornos privados contienen secretos locales y deben permanecer fuera de los archivos compartidos.

## Probar desde Bruno o VS Code

1. Ejecute `python3 scripts/setup.py` y mantenga activo `python3 scripts/serve.py` en otra terminal.
2. Abra Bruno o su extensión de VS Code y seleccione **Open Collection** para abrir una carpeta, por ejemplo `Bruno/Sanctum`. Repita con JWT, Passport, API-Key y Basic-Auth.
3. Seleccione el entorno **Local** generado por el preparador.
4. Configure `.local/localhost.crt` como CA personalizada en los ajustes de certificados y mantenga la verificación TLS activada.
5. Ejecute la colección completa en orden numérico. Revise las respuestas y sus pruebas, incluidos los casos negativos y de revocación.

Para ejecutar una colección por consola, por ejemplo Sanctum, desde la raíz:

```bash
cd Bruno/Sanctum
../../node_modules/.bin/bru run --env Local --cacert ../../.local/localhost.crt --noproxy
cd ../..
```

Para generar reportes que excluyen datos sensibles utilice `npm run test:bruno` desde la raíz. Antes de repetir API Key prepare credenciales nuevas con `python3 scripts/setup.py`, porque la ejecución anterior desactiva la clave principal. Las guías específicas también están en [Bruno/README.md](Bruno/README.md) y [Postman/README.md](Postman/README.md).

## Rutas, solicitudes y respuestas

Agregue estas rutas a la base URL del proyecto. Todas las rutas de esta tabla requieren la credencial correspondiente:

| Método | Ruta | Qué hace | Resultado normal |
| --- | --- | --- | --- |
| GET | `/api/me` | Identifica al usuario o a la aplicación autenticada. | 200 |
| GET | `/api/estudiantes` | Lista estudiantes. | 200 |
| GET | `/api/estudiantes/{id}` | Consulta un estudiante y sus materias. Sustituya `{id}` por un ID real. | 200 o 404 |
| POST | `/api/estudiantes` | Valida y registra un estudiante. | 201 o 422 |
| GET | `/api/materias` | Lista materias. | 200 |
| GET | `/api/matriculas` | Lista matrículas con sus relaciones. | 200 |
| POST | `/api/logout` | Revoca, desactiva o explica el cierre de acceso según el mecanismo. | 200 |

Para registrar un estudiante en Postman, use **Body → raw → JSON**, el encabezado `Content-Type: application/json`, `Accept: application/json` y la autenticación del proyecto:

```json
{
  "nombre": "Lucía",
  "apellidos": "Mora",
  "correo": "lucia@example.test",
  "identificacion": "LAB-001",
  "fecha_nacimiento": "2001-04-15"
}
```

Todos los campos son obligatorios. Se valida formato de correo, longitudes, unicidad del correo y de la identificación y fecha de nacimiento anterior a hoy. La primera creación debe devolver 201; repetir el mismo correo o identificación debe devolver 422. Para repetir la creación manual cambie ambos valores. Las colecciones generan un `run_id` para distinguir ejecuciones.

| Código HTTP | Interpretación en este trabajo |
| --- | --- |
| 200 | Consulta, autenticación o cierre de acceso correcto. |
| 201 | Estudiante creado. |
| 400 | Cuerpo JSON mal formado. |
| 401 | Credencial ausente, inválida, expirada, revocada o desactivada. |
| 403 | Token OAuth sin el scope necesario o intento de utilizar HTTP sin TLS. |
| 404 | Estudiante o ruta inexistente. |
| 422 | Datos de entrada inválidos o duplicados. |
| 429 | Se superaron 60 solicitudes por minuto para un consumidor API Key. |

Los recursos académicos usan `data`; los errores usan `message` y la validación añade `errors`. OAuth conserva su formato `error`/`error_description`. Las contraseñas están protegidas mediante hashing y no se incluyen en las respuestas.

## Cómo funciona y se prueba cada mecanismo

### 1. Sanctum: tokens personales

En `https://localhost:8441`, envíe `POST /api/login` con JSON `{"email":"{{email}}","password":"{{password}}"}`. El servidor verifica las credenciales y devuelve `token`, `token_type` y el usuario sin contraseña. Para las solicitudes siguientes use `Authorization: Bearer {{token}}` o seleccione **Bearer Token** en Postman.

Consulte `/api/me` y los recursos académicos. La vigencia configurada es de 60 minutos. `POST /api/logout` elimina únicamente el token de la solicitud; para obtener otro token vuelva a iniciar sesión.

**Casos que debe comprobar:** login correcto e incorrecto; `/me` con token válido; recursos sin token o con token inválido; token revocado rechazado con 401; dos tokens del mismo usuario y revocación de uno mientras el otro continúa funcionando.

### 2. JWT: token firmado

En `https://localhost:8442`, use `POST /api/login` con el mismo formato de correo y contraseña. La biblioteca `php-open-source-saver/jwt-auth` 2.10.0 devuelve `access_token`, `token_type` y `expires_in`. Envíe después `Authorization: Bearer {{token}}`. Se validan la firma HS256 y los claims, entre ellos `sub`, `iat` y `exp`.

El token dura 60 minutos. `POST /api/refresh` reemplaza un token todavía válido e invalida el anterior. Si ya expiró debe volver a iniciar sesión. `POST /api/logout` añade el token a una lista de revocación persistida en la caché de base de datos. La clave de firma está en `.env`; no se debe borrar la caché de revocación mientras existan tokens revocados vigentes.

**Casos que debe comprobar:** login y `/me`; token con firma alterada; payload alterado; token firmado pero expirado; ausencia de `Authorization`; token enviado por query string rechazado; refresh; token anterior invalidado; logout y revocación. El entorno local incluye `expired_token` para comprobar la expiración.

### 3. Passport: OAuth 2.0 y scopes

En `https://localhost:8443`, el Sistema de Biblioteca se autentica como cliente confidencial mediante **Client Credentials**. Envíe `POST /oauth/token` usando **Body → x-www-form-urlencoded**:

| Campo | Valor |
| --- | --- |
| `grant_type` | `client_credentials` |
| `client_id` | `{{client_id}}` |
| `client_secret` | `{{client_secret}}` |
| `scope` | `estudiantes:read estudiantes:create materias:read matriculas:read` |

Use el `access_token` de la respuesta como `Authorization: Bearer {{token}}`. `/api/me` identifica al cliente OAuth y sus scopes. La institución es propietaria de los recursos, Biblioteca es el cliente, Passport emite el token y las rutas académicas actúan como servidor de recursos.

Los scopes son `estudiantes:read`, `estudiantes:create`, `materias:read` y `matriculas:read`. Solicite un segundo token con solo `materias:read`: debe recibir 200 al consultar materias y 403 al consultar o crear estudiantes. Los tokens duran una hora. Este flujo no emite refresh token: solicite otro access token con las credenciales del cliente. `/api/logout` revoca el token actual. No se habilita el flujo Resource Owner Password Credentials.

**Casos que debe comprobar:** cliente configurado; token obtenido y usado; acceso sin token o con token inválido/expirado; scope insuficiente y correcto; revocación y continuidad de otro token válido.

### 4. API Key: identidad de la aplicación

En `https://localhost:8444`, las claves se crean administrativamente; no hay login público que las emita. El preparador ya genera dos claves y las guarda en el entorno privado. Para consultas envíe `X-API-Key: {{api_key}}`. `/api/me` devuelve la aplicación autenticada; `GET /api/status` es público.

Para registrar o desactivar manualmente una aplicación desde su carpeta:

```bash
cd Proyecto-04-API-Key
php artisan api-client:create "Sistema de Biblioteca"
php artisan api-client:deactivate ID
cd ..
```

Sustituya `ID` por el `client_id` real devuelto al crear el consumidor. El primer comando muestra la clave una sola vez: guárdela en su entorno privado. La base almacena su hash, estado, contador y último uso; las respuestas de identidad no devuelven la clave completa. `POST /api/logout` desactiva la clave presentada. Para rotarla cree una clave nueva y desactive la anterior. No hay expiración automática en esta implementación.

Cada consumidor tiene un límite de 60 solicitudes por minuto. Los registros de uso excluyen la clave. **Casos que debe comprobar:** materias con clave válida; encabezado ausente; clave incorrecta; clave desactivada; segunda aplicación independiente; ruta pública sin clave. Las pruebas Laravel comprueban el límite y la respuesta 429.

### 5. HTTP Basic: credenciales en cada solicitud

En `https://localhost:8445`, seleccione **Authorization → Basic Auth** en Postman e indique `{{email}}` y `{{password}}`. La herramienta construye `Authorization: Basic <Base64(email:password)>`. No necesita calcular Base64 manualmente.

El middleware decodifica las credenciales, busca al usuario y compara su contraseña con el hash. `/api/me` identifica al usuario. `POST /api/login` sirve como comprobación de credenciales y no emite token. Basic exige reenviar las credenciales en cada solicitud. `/api/logout` explica que no hay sesión independiente: deje de enviarlas; para invalidarlas cambie la contraseña.

Si faltan las credenciales o son inválidas, debe recibir 401 con `WWW-Authenticate: Basic realm="API Academica", charset="UTF-8"`. Base64 es reversible; HTTPS protege el transporte.

**Casos que debe comprobar:** estudiantes y `/me` con credenciales válidas; contraseña incorrecta; encabezado ausente; Base64 inválido; falta del separador `:`; esquema de autenticación incorrecto; desafío `WWW-Authenticate`; ausencia de contraseñas en respuestas y almacenamiento mediante hash.

## Consultar y regenerar evidencias

Las rutas de la siguiente tabla son relativas a [Comparacion/Evidencias](Comparacion/Evidencias/README.md). Puede abrir los HTML en un navegador y revisar los JSON y TXT en un editor.

| Archivo | Contenido |
| --- | --- |
| `Laravel/*-phpunit.txt` | Resultados de las pruebas Laravel por proyecto. |
| `Bruno/Sanctum.html`, `Bruno/JWT.html`, `Bruno/Passport.html`, `Bruno/API-Key.html`, `Bruno/Basic-Auth.html` | Reportes de Bruno CLI; existen equivalentes JSON, XML y TXT. |
| `Postman/*-postman.json` | Resultados saneados de las colecciones Postman ejecutadas con Newman. |
| `resumen.json`, `Postman/resumen-postman.json` | Resúmenes de la ejecución completa de Laravel/Bruno y Postman. |
| `Capturas/` | 22 capturas PNG y sus reportes HTML sin conexión; cubren las 152 solicitudes Postman. |

Después de ejecutar `npm test`, para actualizar las capturas:

```bash
python3 scripts/capture-evidence.py
```

Este paso requiere Chrome/Chromium. Las imágenes muestran resultados reales de Postman/Newman renderizados en un navegador; están identificadas como capturas de reportes. Puede revisarlas desde [el índice de capturas](Comparacion/Evidencias/Capturas/README.md). Para guardar evidencia desde la interfaz de Postman, capture el nombre del caso, método/ruta, estado HTTP y resultado de las pruebas, ocultando las credenciales y los tokens.

Los reportes y capturas se sobrescriben al regenerarlos. Las pruebas por HTTP que demuestran el rechazo de conexiones sin TLS no envían credenciales.

## Solución de problemas

| Problema | Qué revisar o hacer |
| --- | --- |
| Falta PHP, Composer, Node, npm, Python u OpenSSL | Compruebe las versiones indicadas en Requisitos e instale la herramienta que falta antes de preparar el laboratorio. |
| `could not find driver` | Compruebe con `php -m` que el PHP de consola tenga PDO SQLite y SQLite habilitados. |
| Composer rechaza requisitos | Lea la extensión o versión faltante y corríjala; las dependencias están fijadas en `composer.lock`. |
| `Address already in use` | Revise si ya dejó `scripts/serve.py` abierto. Use esa instancia o deténgala con Ctrl+C antes de iniciar otra. |
| `Connection refused` | Inicie `python3 scripts/serve.py` y compruebe que la base URL use el puerto HTTPS correcto. |
| Error de certificado | Ejecute la preparación, configure `.local/localhost.crt` como CA y use `localhost` o `127.0.0.1`. Compruebe también su vigencia. |
| El certificado expiró | Detenga los servidores, renueve el certificado con el comando siguiente, vuelva a configurar la CA en su herramienta y reinicie los servidores. |
| 403 por HTTPS | Use `https://localhost:8441` a `8445` según el proyecto. Los puertos 8001–8005 son internos. |
| 401 inesperado | Seleccione el entorno del proyecto, ejecute el login y compruebe que el token o la clave no haya sido revocado o desactivado. |
| API Key deja de funcionar tras las pruebas | Ejecute `python3 scripts/setup.py` y recargue/reimporte el entorno privado actualizado. |
| 403 en Passport | Revise que el access token incluya el scope requerido por esa ruta. |
| 422 al registrar un estudiante | Revise `errors`; cambie correo e identificación si ya existen y compruebe los campos obligatorios. |
| 429 en API Key | Espere a que termine la ventana de 60 segundos antes de volver a usar ese consumidor. |
| Faltan variables en Postman | Importe el entorno privado de `.local/postman/` y ejecute la colección completa en orden. Las plantillas vacías no autentican. |
| El preparador rechaza `.env` | Verifique `APP_ENV=local`, `DB_CONNECTION=sqlite` y una `DEMO_USER_PASSWORD` de al menos 12 caracteres. |

Para renovar únicamente el certificado de laboratorio, con los servidores detenidos y desde la raíz, este comando reemplaza el certificado y su clave TLS local:

```bash
openssl req -x509 -newkey rsa:2048 -nodes -days 30 \
  -keyout .local/localhost.key -out .local/localhost.crt \
  -subj '/CN=localhost' \
  -addext 'subjectAltName=DNS:localhost,IP:127.0.0.1'
chmod 600 .local/localhost.key
```

Las claves de Passport y JWT son distintas de este certificado TLS. No hace falta cambiarlas para renovar HTTPS.

## Tabla comparativa

| Criterio | Sanctum | JWT | Passport / OAuth 2.0 | API Key | HTTP Basic |
| --- | --- | --- | --- | --- | --- |
| Identidad en este taller | Usuario | Usuario (`sub`) | Aplicación cliente Biblioteca | Aplicación consumidora | Usuario |
| Obtención | Correo y contraseña en `/api/login` | Correo y contraseña en `/api/login` | Cliente confidencial en `/oauth/token`, Client Credentials | Registro por consola administrativa | Credenciales del usuario en cada petición |
| Transporte posterior | `Authorization: Bearer` | `Authorization: Bearer` | `Authorization: Bearer` | `X-API-Key` | `Authorization: Basic` |
| Almacenamiento de credencial | Hash en `personal_access_tokens` | Token firmado; clave en `.env`; blacklist en caché | Tokens, clientes y revocación en tablas OAuth; claves RSA fuera de Git | Hash SHA-256 de clave aleatoria, estado y prefijo | Hash de contraseña en `users`; sin token adicional |
| Verificación | Búsqueda de token y hash, usuario y vigencia | Firma HS256, claims, vigencia, usuario y blacklist | Firma, vigencia, revocación, cliente y scopes | Búsqueda por hash, comparación segura y estado | Decodificación Base64 y `Hash::check` |
| Vigencia configurada | 60 minutos | 60 minutos | 60 minutos | Hasta desactivar o rotar | Hasta cambiar la contraseña |
| Revocación | Eliminar token actual | Blacklist hasta que el JWT deje de ser utilizable | Marcar access token revocado | Desactivar clave actual o usar comando administrativo | No existe token independiente; cambiar contraseña |
| Renovación | Volver a iniciar sesión | Refresh de token aún válido; expirado exige login | Nueva solicitud Client Credentials, sin refresh token | Crear clave nueva y retirar anterior | No aplica; contraseña enviada de nuevo |
| Estado en servidor | Sí | Sí para revocación y usuario, aunque la firma se verifica localmente | Sí | Sí | Usuarios persistidos, autenticación sin sesión |
| Autorización demostrada | Acceso académico para usuario autenticado | Acceso académico para usuario autenticado | Scopes de lectura y creación, 403 si faltan | Consumidores activos acceden a las rutas del taller | Acceso académico para usuario autenticado |
| Principal ventaja | Implementación sencilla para API propia; tokens por dispositivo | Formato interoperable con claims firmados y expiración | Protocolo de autorización y permisos explícitos para integraciones | Provisionamiento sencillo de aplicaciones | Simplicidad y soporte generalizado |
| Principal limitación | Consulta al almacenamiento y administración de tokens | Revocación exige estado; no define por sí solo el protocolo completo | Mayor complejidad de configuración, clientes y claves | Sin identidad humana ni scopes implementados en este ejemplo | Reenvía una contraseña de larga duración en cada petición |
| Uso adecuado | Móvil o cliente de API propia | Sistemas que necesitan tokens verificables con un contrato bien definido | Integraciones institucionales y autorización delegada con el flujo adecuado | Integración controlada y de alcance acotado | Laboratorio o servicio interno controlado con HTTPS |
| HTTPS | Obligatorio | Obligatorio | Obligatorio | Obligatorio | Obligatorio; Base64 no cifra |

Los cinco mecanismos se mantienen en aplicaciones independientes. El modelo académico, validaciones y rutas equivalentes permiten comparar autenticación sin cambiar el escenario funcional. Los scopes de Passport muestran además que estar autenticado no implica permiso para ejecutar cualquier operación.

## Respuestas a las doce preguntas del enunciado

### 1. ¿Cuál es la diferencia entre autenticación y autorización?

La autenticación verifica quién realiza la solicitud; la autorización determina si esa identidad puede ejecutar una acción sobre un recurso. En Passport, un token válido con `materias:read` autentica a Biblioteca, pero no le permite listar estudiantes: recibe 403. Una credencial ausente o inválida recibe 401. En Sanctum, JWT y Basic este taller concede acceso académico a cualquier usuario válido; una aplicación real puede añadir políticas y roles por operación.

### 2. ¿Por qué una API Key no necesariamente permite identificar a la persona que utiliza una aplicación?

La clave se entrega a un consumidor como el Sistema Financiero y puede usarse en múltiples procesos o por acciones de diferentes personas. `/api/me` del proyecto API Key devuelve la aplicación, no un usuario humano. Para atribuir acciones a personas es necesario autenticar además al usuario, por ejemplo mediante una sesión o autorización delegada, y registrar ambas identidades.

### 3. ¿Qué diferencia existe entre un token personal de Sanctum y un JWT?

El token personal de Sanctum es una credencial opaca cuya validez se consulta en la base de datos mediante un hash. El JWT contiene claims como `sub`, `iat` y `exp` protegidos por una firma; el receptor puede comprobar criptográficamente su integridad y vigencia. El payload de un JWT firmado normalmente es legible y no debe incluir contraseñas. En este taller Sanctum elimina registros al revocar; JWT usa una blacklist persistente y consulta al usuario.

### 4. ¿Por qué JWT no garantiza por sí solo que un token pueda revocarse inmediatamente?

La firma prueba integridad y la expiración limita la vigencia, pero el token no se entera de que el usuario cerró sesión. Sin un control adicional, un JWT robado puede seguir usándose hasta `exp`. El proyecto JWT habilita una blacklist: logout y refresh invalidan el token anterior. Ese estado debe persistir y compartirse entre instancias; borrar el caché permitiría reutilizar tokens revocados que aún no hayan expirado. Otra estrategia es usar tiempos cortos con un mecanismo de renovación controlado. Cambiar la clave de firma invalida masivamente, no solo el token comprometido.

### 5. ¿Qué aporta OAuth 2.0 que no ofrece una autenticación sencilla mediante API Key?

OAuth 2.0 define roles, flujos de concesión y un ciclo de vida de autorizaciones para clientes con permisos expresados mediante scopes. Puede cubrir autorización delegada de una persona si se selecciona el flujo correspondiente. Una API Key simple solo prueba que el consumidor posee una clave provisionada; no define consentimiento, concesión ni renovación. En Passport, Biblioteca obtiene un access token temporal con Client Credentials y permisos concretos, sin apropiarse de la contraseña de un usuario institucional.

### 6. ¿Qué función cumplen los scopes en OAuth 2.0?

Delimitan los permisos del access token. El proyecto define `estudiantes:read`, `estudiantes:create`, `materias:read` y `matriculas:read`; el middleware exige el permiso de cada ruta. Un token con solo `materias:read` recibe 200 al consultar materias y 403 al consultar o crear estudiantes. La autenticación se conserva, pero la operación queda prohibida. Solicitar un scope no sustituye el control administrativo sobre los permisos que debe recibir cada integración.

### 7. ¿Por qué HTTP Basic requiere HTTPS?

Basic transmite `email:password` codificado en Base64, una representación reversible que no cifra. HTTPS cifra el canal y autentica al servidor mediante su certificado. Sin TLS, quien intercepte una solicitud podría obtener la contraseña. El proyecto rechaza HTTP antes de autenticar y nunca registra el encabezado de autorización. La comprobación negativa de HTTP en Bruno no envía credenciales.

### 8. ¿Cuál mecanismo seleccionaría para una aplicación móvil que consume una API propia? Justifique.

Elegiría Sanctum con un token por dispositivo, HTTPS, almacenamiento seguro del sistema operativo y expiración definida. Ofrece emisión y revocación sencillas sin desplegar todo OAuth para una relación de confianza interna. La prueba de dos tokens muestra que es posible cerrar una sesión sin cerrar la otra. Si la aplicación necesitara autorización de terceros o un proveedor de identidad externo, evaluaría OAuth Authorization Code con PKCE.

### 9. ¿Cuál mecanismo seleccionaría para integrar dos sistemas institucionales? Justifique.

Para servicios de backend confidenciales elegiría Passport con Client Credentials y scopes mínimos. Biblioteca puede consultar estudiantes sin almacenar contraseñas de personas y el access token dura una hora. El secreto permanece en el servidor cliente. Si las consultas fueran en representación de una persona, usaría Authorization Code con PKCE y consentimiento apropiado. Para una integración muy pequeña y controlada, una API Key con rotación y permisos limitados podría ser suficiente, pero este proyecto demuestra con OAuth una separación explícita de permisos.

### 10. ¿Es recomendable habilitar los cinco mecanismos para todas las rutas de una misma API? Explique los riesgos y criterios de diseño.

No como configuración indiscriminada. Aumenta la superficie de ataque, complica la resolución de identidades y puede permitir que un mecanismo con menos restricciones evite las reglas del otro. Una ruta que acepta Basic o una API Key sin scopes podría saltarse las restricciones exigidas a un access token OAuth si no se unifica la autorización. Deben definirse consumidores, guard por grupo de rutas y una política coherente. Los cinco proyectos independientes del taller evitan mezclar esas configuraciones accidentalmente.

### 11. ¿Qué controles adicionales implementaría para proteger una API expuesta públicamente?

Añadiría políticas por recurso y operación, scopes mínimos por cliente, rate limiting por identidad e IP, protección contra fuerza bruta del login, tamaños máximos de solicitud, paginación, rotación de secretos, auditoría sin credenciales, monitoreo de anomalías, actualización de dependencias y copias de seguridad. Validaría los datos, configuraría CORS para los orígenes necesarios y usaría HTTPS con certificados válidos. El taller ya implementa hashing, validación y límites por consumidor API Key; esos controles no sustituyen una política completa de producción.

### 12. ¿Qué relación existe entre autenticación, autorización y rate limiting?

Son controles complementarios: la autenticación verifica la identidad; la autorización limita las acciones permitidas; rate limiting controla cuántas solicitudes se aceptan en un intervalo. Un consumidor autorizado también puede saturar el servicio. En API Key el middleware valida primero la aplicación, comprueba que esté activa y aplica 60 solicitudes por minuto por consumidor. La prueba 61 recibe 429, mientras otra aplicación conserva su propio cupo. En Passport una identidad válida puede recibir 403 por scope insuficiente, independientemente de su cuota.

## Conclusión

La elección depende de quién consume la API, quién posee los recursos y cómo se conceden y retiran permisos. Sanctum resuelve de manera directa el acceso de usuarios de una API propia. JWT aporta un formato firmado que necesita un diseño completo de ciclo de vida. OAuth 2.0 con Passport permite expresar permisos e integrar clientes con un flujo adecuado. API Key identifica aplicaciones con una administración simple y HTTP Basic exige especial cuidado por reenviar contraseñas. En todos los casos se necesitan HTTPS, almacenamiento seguro, validación y pruebas de fallos, junto con autorización proporcional a los recursos expuestos.

## Preparar la entrega

La entrega incluye los cinco proyectos Laravel, README por proyecto, migraciones, seeders y factories necesarios, cinco colecciones Postman, evidencias, tabla comparativa, doce respuestas y conclusión. La comparación y las respuestas están completas en este README y también en [Comparacion/Comparacion-mecanismos.md](Comparacion/Comparacion-mecanismos.md). La [matriz de cumplimiento](Comparacion/Cumplimiento.md) relaciona los requisitos con sus entregables.

Después de actualizar el trabajo, desde la raíz de la copia Git del repositorio:

```bash
python3 scripts/package.py
```

Genera `Entrega.zip`, con una carpeta `Entrega/` que contiene el código, las colecciones, la documentación y las evidencias. Excluye `vendor`, `node_modules`, `.env`, entornos privados, bases SQLite, claves, certificados locales, logs y cachés Python. El script de empaquetado requiere el repositorio Git; para instalar y probar una copia extraída del ZIP no necesita ese paso.

Entregue el ZIP generado. Los `.env`, entornos privados y claves se generan en el equipo de quien vaya a probar el trabajo siguiendo la instalación de este README.
