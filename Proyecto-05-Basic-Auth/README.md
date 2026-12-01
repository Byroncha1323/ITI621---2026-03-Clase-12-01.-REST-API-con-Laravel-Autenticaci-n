# Proyecto 05: HTTP Basic

Aplicación independiente de gestión académica del taller ITI-621. Nombre lógico: `api-academica-basic`. Las carpetas conservan los nombres del trabajo original.

## Instalación y ejecución

La preparación recomendada desde la raíz del repositorio es:

```bash
python3 scripts/setup.py
python3 scripts/serve.py
```

El primer comando prepara las cinco aplicaciones sin borrar datos y genera los entornos privados de Bruno. El segundo mantiene los servidores HTTPS activos. Esta aplicación queda disponible en `https://localhost:8445`.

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

## HTTP Basic implementado

El middleware propio `HttpBasicAuthenticate` protege todas las rutas académicas, `/api/me`, `/api/login` y `/api/logout`. Lee `Authorization: Basic <Base64(email:password)>`, exige el esquema Basic, decodifica Base64 en modo estricto, separa por el primer `:` y compara la contraseña con `Hash::check` sobre el usuario registrado. No mantiene sesión ni cookie.

En Bruno seleccione autenticación Basic e indique las variables `email` y `password` del entorno Local. La biblioteca construye el encabezado. `/api/login` es solamente un equivalente que valida las mismas credenciales y devuelve la identidad; no emite token. `/api/me` devuelve el usuario sin `password` ni `remember_token`.

Las credenciales ausentes, mal formadas o incorrectas reciben JSON con estado 401 y el desafío:

```http
WWW-Authenticate: Basic realm="API Academica", charset="UTF-8"
```

## Ciclo de vida y limitaciones

La contraseña se envía en cada solicitud y se guarda con hashing de Laravel. Base64 es una representación reversible, no cifrado; HTTPS protege el transporte. El middleware común rechaza HTTP con 403 y el laboratorio expone un servidor TLS local. No coloque credenciales en la URL ni registre `Authorization`.

`POST /api/logout` informa que no existe sesión de servidor. Dejar de enviar las credenciales termina su uso en el cliente, pero esas credenciales continúan siendo válidas. Para invalidarlas, cambie la contraseña del usuario mediante un proceso administrativo apropiado. Las pruebas de Laravel comprueban que la contraseña anterior deja de funcionar tras cambiarla. La colección de Bruno comprueba también que logout no simula una revocación inexistente.

Este mecanismo es sencillo para servicios controlados, pero expone repetidamente una contraseña de larga duración y no ofrece scopes, expiración ni revocación independiente por dispositivo. Para integraciones extensas conviene un mecanismo con credenciales de alcance y duración limitados. Referencia: [RFC 7617, HTTP Basic](https://www.rfc-editor.org/rfc/rfc7617).

## Pruebas y evidencias

Desde esta carpeta, `php artisan test --compact` ejecuta las pruebas con SQLite en memoria. Desde la raíz, `npm run test:bruno` ejecuta las cinco colecciones sobre los servidores reales. Abra `Bruno/Basic-Auth` en Bruno o su extensión de VS Code y seleccione **Local** para ejecutar este proyecto. Consulte [la guía compartida](../Bruno/README.md).

Los resultados están en [Comparacion/Evidencias](../Comparacion/Evidencias/README.md). Los archivos `Local.bru`, `.env`, bases SQLite, dependencias y claves no forman parte de la entrega. `composer.lock` fija las versiones verificadas.
