# Proyecto 01: Sanctum

Aplicación independiente de gestión académica del taller ITI-621. Nombre lógico: `api-academica-sanctum`. Las carpetas conservan los nombres del trabajo original.

## Instalación y ejecución

La preparación recomendada desde la raíz del repositorio es:

```bash
python3 scripts/setup.py
python3 scripts/serve.py
```

El primer comando prepara las cinco aplicaciones sin borrar datos y genera los entornos privados de Bruno. El segundo mantiene los servidores HTTPS activos. Esta aplicación queda disponible en `https://localhost:8441`.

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

## Mecanismo y ciclo de vida

Se utiliza Laravel Sanctum 4.5.0 y `Laravel\Sanctum\HasApiTokens` en User. `POST /api/login` recibe `email`, `password` y opcionalmente `device_name`, valida las credenciales con Hash y devuelve `token`, `token_type` y `user` sin contraseña. La clave íntegra se muestra únicamente al emitirla; Sanctum guarda un hash en `personal_access_tokens`.

Las rutas usan `auth:sanctum`; envíe `Authorization: Bearer <token>`. `GET /api/me` devuelve el usuario. `POST /api/logout` elimina únicamente `currentAccessToken()`, por lo que otro token del mismo usuario sigue funcionando. `SANCTUM_EXPIRATION=60` establece una hora; para renovar, autentíquese nuevamente. Un token ausente, inválido, expirado o eliminado produce 401.

La colección demuestra dos tokens simultáneos y la revocación independiente; PHPUnit comprueba también expiración. Véase [documentación oficial de Sanctum](https://laravel.com/docs/13.x/sanctum).

## Pruebas y evidencias

Desde esta carpeta, `php artisan test --compact` ejecuta las pruebas con SQLite en memoria. Desde la raíz, `npm run test:bruno` ejecuta las cinco colecciones sobre los servidores reales. Abra `Bruno/Sanctum` en Bruno o su extensión de VS Code y seleccione **Local** para ejecutar este proyecto. Consulte [la guía compartida](../Bruno/README.md).

Los resultados están en [Comparacion/Evidencias](../Comparacion/Evidencias/README.md). Los archivos `Local.bru`, `.env`, bases SQLite, dependencias y claves no forman parte de la entrega. `composer.lock` fija las versiones verificadas.
