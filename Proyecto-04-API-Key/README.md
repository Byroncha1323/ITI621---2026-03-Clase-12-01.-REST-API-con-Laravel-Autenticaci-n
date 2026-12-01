# Proyecto 04 — Autenticación mediante API Key

* **Nombre lógico:** `api-academica-apikey`
* **Responsable:** Fabricio Vega
* **Encabezado utilizado:** `X-API-Key`

## Instalación y Ejecución

```bash
cd Proyecto-04-API-Key
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve --port=8004
```

## Funcionamiento y Seguridad

* **Identidad de aplicación:** La API Key identifica a la aplicación integradora (`api_clients`), no a un usuario humano.
* **Almacenamiento seguro:** La clave aleatoria (`ak_` + 40 caracteres) se entrega una sola vez en `POST /api/login` y en base de datos solo se guarda su hash SHA-256 (`key_hash`) comparado en tiempo constante con `hash_equals()`.
* **Desactivación y Logs:** `POST /api/logout` cambia el estado a `inactiva` bloqueando futuros consumos (`403 Forbidden`), aplicando rate limiting (60 req/min) y registrando uso en logs sin exponer jamás la clave.
