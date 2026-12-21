@extends('layouts.frontend.guest')

@section('title', 'Forgot Password')


@section('content')
<main class="auth-page">
    
    <img class="auth-bg"  src="{{ asset('frontend/images/login_bg.jpg') }}" alt="">
   
    <div class="auth-intro">
    <a class="auth-brand" href="{{ route('login') }}">    
    
        <i class="fas fa-layer-group text-warning" aria-hidden="true"></i>
        <span>{{ config('app.name', 'TeachYou') }}</span>
        
    </a>
    <p class="auth-welcome-head">Account Recovery</p>
    <p class="auth-headline">Lost your access? Let's get you back in.</p>
    
    </div>

    <section class="auth-card">
        <h1  class="auth-heading">Forgot Password?</h1>
        <p class="auth-subtitle">No worries! Enter your email address below and we'll send you a password reset link.</p>

        @if (session('success'))
        <div class="alert app-alert app-alert-success app-alert-dismissible fade show small" role="alert">
            <i class="fas fa-check-circle me-1" aria-hidden="true"></i> {{ session('success') }}
             <button type="button" class="btn-close"  data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if (session('error') || $errors->any())
        <div class="alert app-alert app-alert-danger app-alert-dismissible fade show small" role="alert">
            
            <i  class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') ?: $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        <form id="forgotPasswordForm" action="{{ route('frontend.forgot.password') }}" method="POST">
            @csrf

            <div class="auth-field-group">
                <label class="auth-field-label" for="email">Email Address <span class="text-danger">*</span></label>
                <input class="auth-field-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                 placeholder="you@email.com" autofocus>
            </div>

            <div class="auth-status-message mt-2 mb-3" role="alert" aria-live="polite" hidden></div>

            <button class="auth-submit-button" type="submit"> Send Reset Link
                <i class="fas fa-paper-plane ms-2" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-footer mt-4">Remembered your password? <a class="auth-link" href="{{ route('login') }}">Back to Sign In</a></p>
        
    </section>
</main>

@endsection

