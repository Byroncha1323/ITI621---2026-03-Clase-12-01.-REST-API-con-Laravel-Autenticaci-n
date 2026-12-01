# Proyecto 03 — OAuth 2.0 con Laravel Passport

- **Nombre lógico:** `api-academica-passport`
- **Responsable:** Sebastián Benavides
- **Flujo seleccionado:** `Client Credentials Grant` (recomendado por RFC 6749 para comunicación máquina a máquina sin intervención de usuario final, evitando el flujo obsoleto ROPC).

## Instalación y Creación del Cliente OAuth

```bash
cd Proyecto-03-Passport
composer install --ignore-platform-req=ext-sodium
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan passport:keys --force
php artisan passport:client --client --name="Sistema de Biblioteca"
php artisan serve --port=8003