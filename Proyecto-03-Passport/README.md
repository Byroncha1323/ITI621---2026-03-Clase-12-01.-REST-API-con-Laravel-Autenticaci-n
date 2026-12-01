# Proyecto 03: Passport

Aplicación independiente de gestión académica del taller ITI-621. Nombre lógico: `api-academica-passport`. Las carpetas conservan los nombres del trabajo original.

## Instalación y ejecución

La preparación recomendada desde la raíz del repositorio es:

```bash
python3 scripts/setup.py
python3 scripts/serve.py
```

El primer comando prepara las cinco aplicaciones sin borrar datos y genera los entornos privados de Bruno. El segundo mantiene los servidores HTTPS activos. Esta aplicación queda disponible en `https://localhost:8443`.

Para preparar solo esta aplicación manualmente, desde su carpeta:

```bash
composer install --no-interaction
cp .env.example .env
php artisan key:generate --no-interaction
```

Defina una contraseña ficticia local de al menos 12 caracteres en `DEMO_USER_PASSWORD` dentro de `.env`, cree `database/database.sqlite` y ejecute `php artisan migrate --seed --no-interaction`. Configure además las credenciales del mecanismo descritas abajo. Sirva `public/` mediante HTTPS o utilice el servidor TLS incluido. No se necesitan npm ni Vite para consumir esta API.

## Rutas y datos

| Método | Ruta | Acceso |
| --- | --- | --- |
| GET | `/api/me` | Protegido |
| GET | `/api/estudiantes` | Protegido |
| GET | `/api/estudiantes/{id}` | Protegido |
| POST | `/api/estudiantes` | Protegido |
| GET | `/api/materias` | Protegido |
| GET | `/api/matriculas` | Protegido |
| POST | `/api/logout` | Protegido |

El seeder crea dos usuarios ficticios, tres estudiantes, tres materias y tres matrículas. Usuario de prueba: `ana.morales@institucion.edu.cr`; la contraseña se toma exclusivamente del `.env` local. Las relaciones Estudiante–Matrícula–Materia están implementadas; el detalle de estudiante incluye materias y el listado de matrículas incluye sus relaciones.

Registro de estudiante:

```json
{
  "nombre": "Lucía",
  "apellidos": "Mora",
  "correo": "lucia@example.test",
  "identificacion": "LAB-001",
  "fecha_nacimiento": "2001-04-15"
}
```

Todos los campos son obligatorios. Se comprueban límites, formato de correo, unicidad de correo e identificación y fecha de nacimiento anterior a hoy. Creación: 201; consulta: 200; validación: 422; estudiante inexistente: 404; credencial ausente o inválida: 401. La API produce JSON y rechaza JSON mal formado con 400. HTTP sin TLS devuelve 403. Las respuestas no exponen contraseñas ni claves privadas.

## OAuth 2.0 implementado

Se utiliza Laravel Passport **13.12.0** y el flujo **Client Credentials** para un cliente confidencial: el servidor del Sistema de Biblioteca. Es una integración máquina a máquina que actúa por autorización institucional, sin delegar la identidad de un estudiante. No se habilita Resource Owner Password Credentials. Si el escenario exigiera consentimiento de cada persona, correspondería Authorization Code con PKCE y no este flujo.

Instalación manual adicional después de migrar:

```bash
php artisan passport:keys --no-interaction
php artisan passport:client --client --name="Sistema de Biblioteca" --no-interaction
```

Conserve el Client ID y el secreto, mostrado una sola vez, en el entorno privado. No ejecute `passport:keys --force` en una instalación existente: cambiar las claves de firma invalida tokens emitidos. `User` implementa `OAuthenticatable` y usa el trait de Passport; el guard `api` está configurado como `passport`. En este flujo sin usuario se utiliza el middleware de Passport `EnsureClientIsResourceOwner`, que valida el cliente y el token, en lugar de exigir un usuario humano mediante `auth:api`.

`POST /oauth/token` recibe `grant_type=client_credentials`, `client_id`, `client_secret` y `scope` separados por espacios. La solicitud de obtención usa el cuerpo estándar OAuth sobre HTTPS; las solicitudes posteriores llevan `Authorization: Bearer <access_token>`.

| Scope | Permiso |
| --- | --- |
| `estudiantes:read` | Listado y detalle de estudiantes |
| `estudiantes:create` | Registrar estudiantes |
| `materias:read` | Consultar materias |
| `matriculas:read` | Consultar matrículas |

Las rutas exigen el scope correspondiente. Un token válido con `materias:read` recibe 403 al consultar estudiantes y 200 al consultar materias. `/api/me` identifica al cliente OAuth y sus scopes, sin exponer su secreto. El controlador utiliza atributos obtenidos de una solicitud validada por el ResourceServer, en vez de confiar en un payload decodificado sin validación.

## Actores y ciclo de vida

- Propietario del recurso: la institución, que controla los datos académicos.
- Cliente OAuth: el Sistema de Biblioteca, servidor confidencial registrado administrativamente.
- Servidor de autorización: Passport en esta aplicación Laravel.
- Access token: autorización temporal concedida a ese cliente, limitada a los scopes solicitados y aceptados.
- Servidor de recursos: las rutas académicas Laravel y el middleware de Passport que valida firma, expiración, revocación y scopes.

Los tokens duran una hora. Client Credentials no emite refresh token: el cliente solicita otro access token usando sus propias credenciales. `/api/logout` revoca el access token actual en `oauth_access_tokens`; otros tokens válidos continúan activos. Para retirar completamente una integración, el administrador debe revocar el cliente y sus tokens. El secreto del cliente se guarda mediante el mecanismo de hashing de Passport y las claves privadas permanecen fuera de Git.

Bruno demuestra obtención, scopes correctos e insuficientes, token inválido, token expirado firmado y revocación. La prueba de expiración no requiere esperar una hora: el preparador construye una credencial local ya expirada. Referencia: [Passport para Laravel 13](https://laravel.com/docs/13.x/passport).

## Pruebas y evidencias

Desde esta carpeta, `php artisan test --compact` ejecuta las pruebas con SQLite en memoria. Desde la raíz, `npm run test:bruno` ejecuta las cinco colecciones sobre los servidores reales. Abra `Bruno/Passport` en Bruno o su extensión de VS Code y seleccione **Local** para ejecutar este proyecto. Consulte [la guía compartida](../Bruno/README.md).

Los resultados están en [Comparacion/Evidencias](../Comparacion/Evidencias/README.md). Los archivos `Local.bru`, `.env`, bases SQLite, dependencias y claves no forman parte de la entrega. `composer.lock` fija las versiones verificadas.
