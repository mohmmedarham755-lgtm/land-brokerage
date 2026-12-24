# Sri Lanka Land & Property

A Laravel foundation for a multilingual land and property marketplace in Sri Lanka.

## Requirements

- PHP 8.5
- Composer
- Node.js and npm
- MySQL for the configured production-style database connection

## Local setup

The existing `.env` file is kept local and is not overwritten. For a fresh checkout:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
npm install
```

Set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` for your MySQL installation. The `.env.example` contains non-secret local connection placeholders. No migrations are run as part of setup.

## Run the application

In separate terminals:

```powershell
npm run dev
```

```powershell
php artisan serve
```

The home page is available at `/en`, `/ta`, and `/si`. `/` redirects to the configured default application locale.

## Project structure

- `app/Enums`, `app/Http`, `app/Models`, `app/Services`: application architecture
- `database/migrations`: database schema changes
- `lang/en`, `lang/ta`, `lang/si`: interface translations
- `resources/views/components`: reusable Blade components
- `resources/views/frontend`: public-facing layouts and pages
- `resources/views/admin`, `resources/views/staff`, `resources/views/customer`: reserved view areas
- `resources/css`, `resources/js`: Vite-managed Bootstrap 5 assets

Run the test suite with `composer test`.
