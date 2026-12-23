<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use App\Extensions\SecureDatabaseSessionHandler;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\ConnectionInterface;
use App\View\Composers\SidebarLeftComposer;
use App\View\Composers\NavbarComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\Models\SecuritySetting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.frontend.partials.navbar', NavbarComposer::class);
        View::composer('frontend.partials.sidebar-left', SidebarLeftComposer::class);
        
        if (config('app.env') === 'production' || str_contains(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Session::extend('secure_db', function ($app) {
            $table = $app['config']['session.table'];
            $lifetime = $app['config']['session.lifetime'];
            $connection = $app['db']->connection($app['config']['session.connection']);

            return new SecureDatabaseSessionHandler($connection, $table, $lifetime, $app);
        });

        // Per-IP limit on admin login, so unknown usernames can't be tried endlessly.
        // locked_seconds is what the login page's countdown reads.
        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(SecuritySetting::valueOf('admin_login_ip_per_minute', 10))
                ->by($request->ip())
                ->response(fn (Request $request, array $headers) => response()->json([
                    'message' => 'Too many login attempts.',
                    'locked_seconds' => (int) $headers['Retry-After'],
                ], 429));
        });
    }
}
