# Zanini Services

Internal hub application for Zanini Services. A single, secured login leads
to a dashboard with a sidebar that will host future internal sub-apps.

Built on **Laravel 9** / **PHP 8.0+**, plain MySQL, server-rendered Blade
views, and a small hand-rolled admin design system (no frontend framework,
no build step required).

## Why there's no "users" table

There is exactly **one** operator account for this app, defined entirely by
environment variables — no registration, no user table, no password-reset
emails. See [Security model](#security-model) below for the full reasoning
and [`app/Auth/HardcodedUserProvider.php`](app/Auth/HardcodedUserProvider.php)
for the implementation.

## Security model

- **Password storage:** bcrypt via `Hash::make()` / `Hash::check()`
  (Laravel's default hasher, backed by PHP's `password_hash`/`password_verify`).
  The hash lives in `ADMIN_PASSWORD_HASH` in `.env` — never in code, never
  in a database.
- **Session handling:** session ID is regenerated on every successful login
  (`$request->session()->regenerate()`), preventing session fixation. Logout
  fully invalidates the session and rotates the CSRF token
  (`session()->invalidate()` + `regenerateToken()`).
- **Cookies:** `HttpOnly` always on; `Secure` on in production
  (`SESSION_SECURE_COOKIE`, auto-true when `APP_ENV=production`);
  `SameSite=Strict` by default (`config/session.php`).
- **CSRF:** automatic on every POST/PUT/PATCH/DELETE via Laravel's
  `VerifyCsrfToken` middleware + `@csrf` in every form.
- **Brute-force protection:** failed login attempts are throttled per
  `username + IP` (`Illuminate\Support\Facades\RateLimiter`), locking out
  after `ADMIN_MAX_LOGIN_ATTEMPTS` (default 5) for
  `ADMIN_LOGIN_LOCKOUT_SECONDS` (default 60s). The `/login` POST route also
  has a blanket `throttle:10,1` middleware as defense in depth.
- **XSS:** Blade auto-escapes all output (`{{ }}`); no raw `{!! !!}` is used
  for user input anywhere in the app.
- **Input handling:** all form input is validated with Laravel's validator
  before it touches a service or the database.

### Rotating the admin password

```bash
php artisan tinker --execute="echo Hash::make('your-new-password');"
```

Copy the resulting hash into `ADMIN_PASSWORD_HASH` in the server's `.env`
file and you're done — no deploy or migration needed.

## Local setup

**Requirements:** PHP 8.0+, Composer 2, MySQL (or MariaDB), a webserver
(XAMPP/Apache, or just `php artisan serve`).

```bash
# 1. Install PHP dependencies
composer install

# 2. Copy the environment file and generate an app key
cp .env.example .env
php artisan key:generate

# 3. Create the database(s) (adjust credentials to your local MySQL)
mysql -u root -e "CREATE DATABASE zanini_services CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE zanini_services_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Point .env at your local database, then run migrations
php artisan migrate

# 5. Generate a bcrypt hash for your local admin password and set
#    ADMIN_USERNAME / ADMIN_PASSWORD_HASH in .env
php artisan tinker --execute="echo Hash::make('ChangeMe123!');"

# 6. Serve the app
php artisan serve
# -> http://127.0.0.1:8000  (redirects to /login, then /admin/dashboard)
```

### Running tests

```bash
composer test
# or directly:
php artisan test
```

`tests/IntegrationTestCase` uses `RefreshDatabase` against the dedicated
`zanini_services_test` database (configured in `phpunit.xml`) and skips
itself gracefully if that database isn't reachable, so the suite still runs
on a fresh machine without MySQL configured yet.

## Project structure

```
app/
  Auth/                    Custom "hardcoded" auth provider (no users table)
  Console/Commands/        Artisan commands (daily automations, etc.)
  Http/Controllers/
    Admin/                 All back-office controllers
      Auth/                Login controller
    CronController.php     Token-gated HTTP cron trigger
  Models/                  AdminUser (non-Eloquent), Item (example resource)
  Services/                Fat services - business/persistence logic
  helpers.php              Small global helpers (asset_v, ...)
config/
  admin.php                Single-admin credentials + login throttling + cron token
docs/
  UI_GUIDELINES.md         Design system reference (colors, breakpoints, components)
public/
  css/admin.css            Design tokens + core admin components
  js/admin.js               Sidebar drawer + password show/hide toggles
resources/views/
  admin/layouts/app.blade.php   Topbar + sidebar + flash + @yield sections
  admin/auth/login.blade.php
  admin/dashboard/index.blade.php
  admin/items/                  Example CRUD (index/create/edit/_form)
routes/web.php
tests/
  IntegrationTestCase.php  RefreshDatabase + skip-if-DB-down base class
  Support/ActsAsAdmin.php  Test helper trait to log in as the admin
  Feature/Auth/LoginTest.php
  Feature/Admin/ItemsTest.php
.github/workflows/deploy.yml         CI/CD: rsync + remote artisan deploy
.github/scripts/remote-laravel-deploy.sh
.cursor/rules/                       Cursor agent rules (mobile-first, sizing, deploy)
.cursorrules                         Mobile-first mandate
```

## Adding a new sub-app

1. Add a controller under `app/Http/Controllers/Admin/` and, if there's
   real logic, a service under `app/Services/`.
2. Add routes inside the existing `admin.` route group in `routes/web.php`.
3. Add views under `resources/views/admin/{feature}/` that
   `@extends('admin.layouts.app')` and reuse the classes documented in
   [`docs/UI_GUIDELINES.md`](docs/UI_GUIDELINES.md).
4. Add a link in `resources/views/admin/partials/sidebar.blade.php`.

The `Items` resource (`app/Models/Item.php`,
`app/Http/Controllers/Admin/ItemController.php`,
`resources/views/admin/items/`) is a working reference implementation for
this pattern.

## Deployment

Deploys to production (`zaniniservices.space`, Hostinger) automatically on
every push to `main` via [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml):
rsync the repo to the server, then run
[`.github/scripts/remote-laravel-deploy.sh`](.github/scripts/remote-laravel-deploy.sh)
over SSH (`composer install --no-dev`, `migrate --force`, cache warm-up).

See [`.cursor/rules/deployment.mdc`](.cursor/rules/deployment.mdc) for the
production path, required GitHub secrets, document-root notes, and the HTTP
cron trigger (`GET /cron/run?token=...`) used since shared hosting doesn't
offer a reliable crontab.

**Before the first deploy works**, you must:

1. Update `DEPLOY_ROOT` in `.github/workflows/deploy.yml` with the real
   Hostinger username.
2. Set the domain's Document Root in hPanel to `public_html/public`.
3. Create `.env` by hand on the server (from `.env.example`) — it is never
   synced by CI.
4. Add the `SSH_KNOWN_HOSTS`, `SSH_PRIVATE_KEY`, `SSH_HOST`, `SSH_PORT`,
   `SSH_USER` secrets to the `PROD` GitHub Actions environment.
