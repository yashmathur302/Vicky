<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Middleware\CheckAdminStatus;
use App\Services\Frontend\Auth\VerificationReminderService;

//redirects
Route::get('/', fn () => redirect()->route('login'));
Route::get('/admin', fn () => redirect()->route('admin.auth.login'));
  
Route::prefix('admin')->name('admin.')->group(function () {

    // unsecured routes  Guest accessible
    Route::middleware('guest:admin')->group(function () {

        Route::get('/login', [LoginController::class, 'showLoginForm'])->name('auth.login');
        Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:admin-login')->name('login');

        Route::get('/forgot/password', [ForgotPasswordController::class, 'showForgotForm'])->name('forgot.password.index');
        Route::post('/forgot/password', [ForgotPasswordController::class, 'sendResetLink'])->name('forgot.password');

        Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset.index');
        Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.reset');

    });

    // secured routes (user Ruotes)
    Route::middleware(['auth:admin', 'check.admin'])->group(function () {
        
        Route::get('/keep-active', function() { return response()->json(['status' => 'active']); })->name('keep.active');
        
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        

        Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
            
            Route::get('list', 'index')->name('list');
            Route::get('create', 'create')->name('create.index');
            Route::post('create', 'store')->name('create');
            Route::get('update/{id}', 'edit')->name('update.index');
            Route::post('update/{id}', 'update')->name('update');
            Route::delete('delete/{id}', 'destroy')->name('delete');
            Route::get('banned-users', 'banned')->name('banned_user');
        });

        Route::prefix('events')->name('events.')->controller(EventController::class)->group(function () {
            Route::get('list', 'index')->name('list');
            Route::get('update/{id}', 'edit')->name('update.index');
            Route::post('update/{id}', 'update')->name('update');
            Route::delete('delete/{id}', 'destroy')->name('delete');
        });

        Route::prefix('categories')->name('categories.')->controller(CategoryController::class)->group(function () {
            Route::get('list', 'index')->name('list');
            Route::post('create', 'store')->name('create');
            Route::post('update/{id}', 'update')->name('update');
            Route::delete('delete/{id}', 'destroy')->name('delete');
        });
    }); 
    
});


Route::get('/internal/verification-reminders/{token}', function (string $token, VerificationReminderService $service) {
    abort_unless(hash_equals((string) config('verification.ping_token'), $token), 404);
    return response()->json($service->run());
});

// Private files (.env, .git, composer...) show the 403 page. The .htaccess files send such requests here.
Route::get('/{path}', fn () => abort(403))
    ->where('path', '(?i)(?:forbidden|(?:.*/)?\.(?!well-known).*|(?:.*/)?composer\.(?:json|lock|phar)|(?:app|bootstrap|config|database|resources|routes|tests|vendor)(?:/.*)?|storage/(?:app|framework|logs)(?:/.*)?|artisan|error_log|package(?:-lock)?\.json|phpunit\.xml|vite\.config\.js)')
    ->withoutMiddleware('web') // no session, so it works even if the database is down
    ->name('forbidden');
