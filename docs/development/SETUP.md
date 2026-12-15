# Development Setup

## Requirements

- Windows + Laragon
- PHP 8.2
- Composer 2.8+
- Node.js 22+ and npm 10+
- MySQL 8

## Laragon and database

1. Start Apache/Nginx and MySQL in Laragon.
2. Create a database for the project, for example `d2c_support`.
3. Set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=d2c_support`, `DB_USERNAME=root`, and `DB_PASSWORD` in `.env`.
4. Do not run `migrate:fresh`, `db:wipe`, or destructive SQL against an existing database.

For a fresh database, run:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

If the target database already contains the application tables but no Laravel `migrations` table, verify the existing schema before starting; do not rerun migrations blindly.

## Demo data

The repository includes `docs/database/seed.sql`. Import it manually in MySQL Workbench, phpMyAdmin, or Laragon's database tool after the schema is available.

For a fresh Laravel-managed database, the PHP seeder is also available:

```powershell
php artisan db:seed --class=DatabaseSeeder
```

The demo tenant slug is `lumiere-skincare`.

## Run the application

```powershell
php artisan serve
npm run dev
```

Open `http://127.0.0.1:8000`.

## Queue

Queue processing uses `database` in `.env`. In local development, run:

```powershell
php artisan queue:listen --tries=1 --timeout=0
```

AI functionality can be demonstrated with mocked responses/tests. OpenRouter configuration is optional now:

```text
OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
OPENROUTER_MODEL=
OPENROUTER_TIMEOUT=30
OPENROUTER_SUPPORTS_TOOLS=true
```

Do not commit a real API key.
