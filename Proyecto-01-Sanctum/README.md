# Proyecto 01 — Autenticación con Tokens Personales (Laravel Sanctum)

**Nombre lógico del proyecto:** `api-academica-sanctum`  
**Responsable:** Byron Chacón  
**Tecnología:** Laravel 13 + Laravel Sanctum

## 1. Configuración e Instalación

```bash
cd Proyecto-01-Sanctum
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve --port=8001
```

## 2. Cómo se genera, utiliza y revoca el token
1. **Emisión (`POST /api/login`):** El usuario envía `email` y `password` (y opcionalmente `device_name`). Laravel verifica el hash Bcrypt y emite un token personal con `$user->createToken(...)->plainTextToken`. Sanctum almacena únicamente su hash **SHA-256** en `personal_access_tokens`.
2. **Uso:** Se envía en el encabezado HTTP `Authorization: Bearer <token>` hacia las rutas protegidas por `auth:sanctum`.
3. **Expiración:** Controlada en `config/sanctum.php` mediante `'expiration' => env('SANCTUM_EXPIRATION', null)`.
4. **Revocación (`POST /api/logout`):** Ejecuta `$request->user()->currentAccessToken()->delete()`, eliminando únicamente el token de la sesión actual sin afectar otros tokens activos del mismo usuario.

## 3. Rutas Expuestas
- `POST /api/login` (Público)
- `POST /api/logout` (Protegido `auth:sanctum`)
- `GET /api/me` (Protegido `auth:sanctum`)
- `GET /api/estudiantes`, `GET /api/estudiantes/{id}`, `POST /api/estudiantes` (Protegido `auth:sanctum`)
- `GET /api/materias`, `GET /api/matriculas` (Protegido `auth:sanctum`)
