<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Single Administrator Account
    |--------------------------------------------------------------------------
    |
    | Zanini Services has exactly one operator account, defined entirely by
    | environment variables. There is no "users" table and no registration
    | flow. To rotate the password, generate a new bcrypt hash and update
    | ADMIN_PASSWORD_HASH on the server - for example:
    |
    |   php artisan tinker
    |   >>> Hash::make('your-new-password');
    |
    */

    'username' => env('ADMIN_USERNAME'),

    'password_hash' => env('ADMIN_PASSWORD_HASH'),

    /*
    |--------------------------------------------------------------------------
    | Login Throttling
    |--------------------------------------------------------------------------
    |
    | After this many failed attempts for a given username + IP combination,
    | further attempts are blocked for the configured lockout window.
    |
    */

    'max_login_attempts' => (int) env('ADMIN_MAX_LOGIN_ATTEMPTS', 5),

    'lockout_seconds' => (int) env('ADMIN_LOGIN_LOCKOUT_SECONDS', 60),

    /*
    |--------------------------------------------------------------------------
    | Remember Me
    |--------------------------------------------------------------------------
    |
    | Minutes the remember-me cookie stays valid (30 days). The cookie is
    | HttpOnly and SameSite=Lax. It is Secure when SESSION_SECURE_COOKIE
    | is true, which is the production setting.
    |
    */

    'remember_minutes' => 60 * 24 * 30,

    /*
    |--------------------------------------------------------------------------
    | HTTP Cron Token
    |--------------------------------------------------------------------------
    |
    | Shared-hosting friendly daily automation trigger. An external cron
    | service (e.g. cron-job.org) hits GET /cron/run?token=... on a schedule.
    |
    */

    'cron_token' => env('CRON_HTTP_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | USD → CAD fallback rate
    |--------------------------------------------------------------------------
    |
    | Used when the live Bank of Canada / Frankfurter feed cannot be reached.
    | Airbnb stays quoted in USD are converted to CAD at this rate in that case.
    |
    */

    'usd_cad_rate' => (float) env('USD_CAD_RATE', 1.38),

];
