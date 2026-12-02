<?php

namespace App\Providers;

use App\Auth\AdminSessionGuard;
use App\Auth\HardcodedUserProvider;
use App\Models\AdminRememberToken;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Auth::provider('hardcoded', function ($app, array $config) {
            return new HardcodedUserProvider($app['hash']);
        });

        Auth::extend('session', function ($app, $name, array $config) {
            $guard = new AdminSessionGuard(
                $name,
                Auth::createUserProvider($config['provider'] ?? null),
                $app['session.store'],
                null,
                null,
                $app['config']->get('hashing.rehash_on_login', true),
                $app['config']->get('auth.timebox_duration', 200000),
                $app['config']->get('app.key'),
            );

            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));
            $guard->setRememberDuration((int) config('admin.remember_minutes', 60 * 24 * 30));

            return $guard;
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->guard !== 'web') {
                return;
            }

            $this->forgetRememberTokens();

            $guard = Auth::guard('web');

            if ($guard instanceof AdminSessionGuard) {
                $guard->queueForgetRememberCookie();
            }
        });
    }

    /**
     * Drop every remember token on logout. Login tests that have no
     * database must still be able to sign out.
     */
    protected function forgetRememberTokens(): void
    {
        try {
            if (Schema::hasTable('admin_remember_tokens')) {
                AdminRememberToken::query()->delete();
            }
        } catch (Throwable $e) {
            // The token table is absent when auth tests run without migrations.
        }
    }
}
