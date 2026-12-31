<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Frontend\AuthController as FrontendAuthController;

use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\PostController;
use App\Http\Controllers\Frontend\CommentController;
use App\Http\Controllers\Frontend\Auth\RegisterController;
use App\Http\Controllers\Frontend\Auth\LoginController;
use App\Http\Controllers\Frontend\Auth\ForgotPasswordController;
use App\Http\Controllers\Frontend\Auth\ResetPasswordController;


// Guest routes
Route::middleware('guest:web')->controller(FrontendAuthController::class)->group(function ()
{
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login-submit', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.submit');

// Route::get('/login', 'getLogin')->name('login');
// Route::post ('/login-submit', 'postLogin')->name('login.submit');

Route::get('/register', [RegisterController::class, 'create'])->name('register');
Route::post('/register-submit', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.submit');

Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('frontend.forgot.password.index');
Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('frontend.forgot.password');

// Route::get('/forgot-password', 'getForgotPassword')->name('frontend.forgot.password.index');
// Route::post('/forgot-password', 'postForgotPassword')->name('frontend.forgot.password');


Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('frontend.password.reset.index');
Route::post('/reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('frontend.password.reset');

// Route::get('/reset-password/{token}', 'getResetPassword')->name('frontend.password.reset.index');
//  Route::post('/reset-password', 'postResetPassword')->name('frontend.password.reset');
 
});




// Frontend authentication routes:
Route::controller(FrontendAuthController::class)->group(function () {
    Route::get('/account/report/{user}/{hash}', 'getReport')->name('account.report');
    Route::post('/account/report', 'postReport') ->name('account.report.submit');
    

    // Email verifyy
     Route::get('/email/verify/{id}/{hash}', 'verifyEmail')
        ->name('verification.verify');
});


// user routes
Route::middleware(['auth:web', 'check.user', 'check.banned'])->group(function () {

    Route::get('/keep-active', function() 
    
    { return response()->json(['status' => 'active']); })->name('keep.active');

    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    
    Route::get('/feed', [HomeController::class, 'feed'])->middleware('throttle:feed')->name('feed.load');
    
     Route::post('/post/store', [PostController::class, 'store'])->name('post.store');
     
    Route::delete('/post/delete/{id}', [PostController::class, 'destroy'])->name('post.destroy');
    
    Route::put('/post/{id}', [PostController::class,  'update'])->name('post.update'); 
     Route::post('/post/like', [PostController::class, 'toggleLike'])->name('post.like');
     
    Route::get('/post/{id}/likes',  [PostController::class, 'getLikesData'])->name('post.likes.data');

    Route::post('/email/verification-notification',  [FrontendAuthController::class,  'resendVerificationEmail'])
    //  ->middleware(['throttle:1,1']) 
     ->name('verification.send');

    Route::get('/posts/comments/counts', [CommentController::class, 'counts'])
        ->middleware('throttle:comment-load')
        ->name('post.comments.counts');
    Route::get('/posts/{postId}/comments', [CommentController::class, 'index'])
        ->middleware('throttle:comment-load')
        ->name('post.comments.index');
    Route::post('/posts/{postId}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:comment')
        ->name('post.comments.store');


    Route::get('/comments/{commentId}/replies', [CommentController::class, 'replies'])
        ->middleware('throttle:comment-load')
        ->name('post.comments.replies');

    Route::patch('/comments/{commentId}', [CommentController::class, 'update'])
        ->middleware('throttle:comment-action')
        ->name('post.comments.update');
    Route::delete('/comments/{commentId}', [CommentController::class, 'destroy'])
        ->middleware('throttle:comment-action')
        ->name('post.comments.destroy');

    Route::post('/comments/{commentId}/reactions', [CommentController::class, 'react'])
        ->middleware('throttle:comment-action')
        ->name('post.comments.react');
    Route::get('/comments/{commentId}/reactions', [CommentController::class, 'reactions'])
        ->middleware('throttle:comment-load')
        ->name('post.comments.reactions');
});


