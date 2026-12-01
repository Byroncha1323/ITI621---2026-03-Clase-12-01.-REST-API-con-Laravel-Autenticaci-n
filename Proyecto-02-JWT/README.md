# Proyecto 02: JWT

Aplicación independiente de gestión académica del taller ITI-621. Nombre lógico: `api-academica-jwt`. Las carpetas conservan los nombres del trabajo original.

## Instalación y ejecución

La preparación recomendada desde la raíz del repositorio es:

```bash
python3 scripts/setup.py
python3 scripts/serve.py
```

El primer comando prepara las cinco aplicaciones sin borrar datos y genera los entornos privados de Bruno. El segundo mantiene los servidores HTTPS activos. Esta aplicación queda disponible en `https://localhost:8442`.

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

## Paquete y configuración JWT

Se seleccionó `php-open-source-saver/jwt-auth` **2.10.0**: su `composer.json` admite Illuminate 12/13 y PHP ^8.3; Composer resolvió la instalación con Laravel 13.44.1 y PHP 8.5.12 sin omitir requisitos. El modelo implementa `JWTSubject`; el guard `api` usa `jwt`. Véase el [paquete oficial](https://github.com/PHP-Open-Source-Saver/jwt-auth) y el `composer.lock` incluido.

La instalación manual del paquete es `composer require php-open-source-saver/jwt-auth:^2.10`; ya está declarada y bloqueada. `php artisan jwt:secret` genera una clave de firma en `.env` cuando se prepara manualmente; el preparador genera una clave aleatoria equivalente. `.env.example` deja `JWT_SECRET` vacío. El algoritmo es HS256, vigencia `JWT_TTL=60` minutos y ventana configurada `JWT_REFRESH_TTL=20160` minutos.

`POST /api/login` valida correo y contraseña y emite un JWT con `sub`, `iat`, `exp`, `nbf`, `iss` y `jti`, sin información sensible. Devuelve `access_token`, `token_type` y `expires_in`. Envíe `Authorization: Bearer <JWT>`. La biblioteca verifica firma, tiempos y claims; el parser se limita al encabezado de autorización y no acepta query string.

## Renovación y revocación

`POST /api/refresh`, protegido con `auth:api`, reemplaza un token todavía válido y revoca el anterior. Aunque la biblioteca ofrece una ventana de refresh más extensa, este contrato exige que el token no haya expirado para acceder al endpoint. Si expiró, vuelva a iniciar sesión. `POST /api/logout` añade el JWT a la blacklist hasta que ya no sea utilizable. La blacklist usa el caché de Laravel; en el laboratorio es persistente en base de datos. No lo cambie a `array` en una API real, no borre ese caché mientras haya tokens revocados vigentes y use almacenamiento compartido al tener varias instancias.

La solución no es completamente stateless: valida criptográficamente cada JWT, pero necesita almacenamiento para la revocación anticipada. Cerrar el cliente no revoca el token. Bruno prueba firma y payload alterados, JWT expirado firmado correctamente, omisión de autorización, refresh y logout; PHPUnit comprueba los claims y la expiración con reloj controlado. Referencia: [RFC 7519](https://www.rfc-editor.org/rfc/rfc7519).

## Pruebas y evidencias

Desde esta carpeta, `php artisan test --compact` ejecuta las pruebas con SQLite en memoria. Desde la raíz, `npm run test:bruno` ejecuta las cinco colecciones sobre los servidores reales. Abra `Bruno/JWT` en Bruno o su extensión de VS Code y seleccione **Local** para ejecutar este proyecto. Consulte [la guía compartida](../Bruno/README.md).

Los resultados están en [Comparacion/Evidencias](../Comparacion/Evidencias/README.md). Los archivos `Local.bru`, `.env`, bases SQLite, dependencias y claves no forman parte de la entrega. `composer.lock` fija las versiones verificadas.
