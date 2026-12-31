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
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\SecuritySetting;
use Illuminate\Mail\Markdown;

class AppServiceProvider extends ServiceProvider
{
    //Register any application services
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
        Markdown::withSecuredEncoding();
        View::composer('emails.*', function ($view) {
            $safe = fn ($name) => preg_replace('~[.:/@]~', "\u{200C}$0\u{200C}", (string) $name);
            $data = $view->getData();

            if (isset($data['user'])) {
                $view->with('user', (clone $data['user'])->forceFill(['name' => $safe($data['user']->name)]));
            }

            if (isset($data['name'])) {
                $view->with('name', $safe($data['name']));
            }
        });
        
        if (config('app.env') === 'production' || str_contains(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Session::extend('secure_db', function ($app) {
            $table = $app['config']['session.table'];
            $lifetime = $app['config']['session.lifetime'];
            $connection = $app['db']->connection($app['config']['session.connection']);

            return new SecureDatabaseSessionHandler($connection, $table, $lifetime, $app);
        });

        
        // Frontend limits come from security_settings, the second value is used if the row is missing
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(SecuritySetting::valueOf('frontend_register_ip_per_minute', 10))->by($request->ip()));

        RateLimiter::for('feed', fn (Request $request) => Limit::perMinute(SecuritySetting::valueOf('frontend_feed_per_minute', 60))->by($request->user()?->id ?: $request->ip()));

        // Comments, per user: posting, changing (edit / delete / react) and loading are counted separately
        $tooManyRequests = fn (Request $request, array $headers) => response()->json([
            'message' => 'You are doing this too fast. Please try again in ' . $headers['Retry-After'] . ' seconds.',
        ], 429, $headers);

        RateLimiter::for('comment', fn (Request $request) => Limit::perMinute(SecuritySetting::valueOf('frontend_comment_per_minute', 30))->by($request->user()?->id ?: $request->ip())->response($tooManyRequests));

        RateLimiter::for('comment-action', fn (Request $request) => Limit::perMinute(SecuritySetting::valueOf('frontend_comment_action_per_minute', 60))->by($request->user()?->id ?: $request->ip())->response($tooManyRequests));

        RateLimiter::for('comment-load', fn (Request $request) => Limit::perMinute(SecuritySetting::valueOf('frontend_comment_load_per_minute', 180))->by($request->user()?->id ?: $request->ip())->response($tooManyRequests));

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(SecuritySetting::valueOf('frontend_login_ip_per_minute', 10))->by($request->ip())->response(function (Request $request, array $headers) {
                return response()->json([
                    'message' => 'Too many login attempts.',
                    'locked_seconds' => (int) $headers['Retry-After'],
                ], 429, $headers);
            });
        });
        

        // Per-IP limit on admin login, so unknown usernames can't be tried endlessly.
        // The limit comes from security_settings; locked_seconds is what the login page's countdown reads.
        RateLimiter::for('admin-login', function (Request $request) {
            return Limit::perMinute(SecuritySetting::valueOf('admin_login_ip_per_minute', 10))
                ->by($request->ip())
                ->response(fn (Request $request, array $headers) => response()->json([
                    'message' => 'Too many login attempts.',
                    'locked_seconds' => (int) $headers['Retry-After'],
                ], 429, $headers));
        });
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(SecuritySetting::valueOf('frontend_reset_ip_per_minute', 10))->by($request->ip())->response(function (Request $request, array $headers) {
                return response()->json([
                    'message' => 'Too many requests.',
                    'locked_seconds' => (int) $headers['Retry-After'],
                ], 429, $headers);
            });
        });
    }
}
