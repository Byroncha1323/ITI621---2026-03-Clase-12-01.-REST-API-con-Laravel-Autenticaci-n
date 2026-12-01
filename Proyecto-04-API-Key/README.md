# Proyecto 04: API-Key

Aplicación independiente de gestión académica del taller ITI-621. Nombre lógico: `api-academica-apikey`. Las carpetas conservan los nombres del trabajo original.

## Instalación y ejecución

La preparación recomendada desde la raíz del repositorio es:

```bash
python3 scripts/setup.py
python3 scripts/serve.py
```

El primer comando prepara las cinco aplicaciones sin borrar datos y genera los entornos privados de Bruno. El segundo mantiene los servidores HTTPS activos. Esta aplicación queda disponible en `https://localhost:8444`.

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

## Provisionamiento administrativo de aplicaciones

La clave identifica a la aplicación, no a un usuario. La tabla `api_clients` almacena nombre, prefijo visible, hash SHA-256, estado, contador de solicitudes, último uso y timestamps. La clave usa 64 caracteres aleatorios generados por `Str::random` más el prefijo `ak_`. El hash rápido es apropiado para claves de alta entropía generadas aleatoriamente; las contraseñas humanas se protegen con el hasher de Laravel.

```bash
php artisan api-client:create "Sistema de Biblioteca"
php artisan api-client:deactivate ID
```

El primer comando devuelve JSON con `client_id` y `api_key` **una sola vez**. Solo un administrador con acceso a la consola puede crear consumidores. No hay endpoint público para autoemitir claves. Esto implementa el mecanismo equivalente a login permitido por el enunciado; `POST /api/login` devuelve 404.

## Uso, revocación y registro

Envíe `X-API-Key: <clave>` sobre HTTPS. El middleware propio `ValidateApiKey` calcula el hash, busca al consumidor, compara con `hash_equals` y exige `estado=activa`. Credencial ausente, incorrecta o desactivada produce 401. `GET /api/status` es público y demuestra que no todas las rutas requieren clave; siempre requiere HTTPS.

`GET /api/me` devuelve la aplicación, sin `key_hash` ni clave íntegra. `POST /api/logout` desactiva la clave actual. También puede desactivarse administrativamente con el comando anterior. No existe renovación automática ni fecha de vencimiento en este diseño: rote creando una clave nueva y desactivando la antigua. El preparador registra dos consumidores distintos para probar independencia.

Cada acceso autenticado incrementa `solicitudes_totales` y actualiza `ultimo_uso_at`. Los logs incluyen ID, nombre de aplicación, ruta sin query string y método; no registran `X-API-Key`. Se limita a 60 solicitudes por minuto por consumidor; excederlo devuelve 429. PHPUnit demuestra que otra aplicación conserva su propio límite.

Bruno prueba materias con y sin clave, clave incorrecta, otra aplicación, estado público y desactivación. Referencia de middleware: [Laravel 13](https://laravel.com/docs/13.x/middleware).

## Pruebas y evidencias

Desde esta carpeta, `php artisan test --compact` ejecuta las pruebas con SQLite en memoria. Desde la raíz, `npm run test:bruno` ejecuta las cinco colecciones sobre los servidores reales. Abra `Bruno/API-Key` en Bruno o su extensión de VS Code y seleccione **Local** para ejecutar este proyecto. Consulte [la guía compartida](../Bruno/README.md).

Los resultados están en [Comparacion/Evidencias](../Comparacion/Evidencias/README.md). Los archivos `Local.bru`, `.env`, bases SQLite, dependencias y claves no forman parte de la entrega. `composer.lock` fija las versiones verificadas.
