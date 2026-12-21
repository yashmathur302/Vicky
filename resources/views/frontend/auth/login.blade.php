
@extends('layouts.frontend.guest')

@section('title', 'Sign In')

@section('content')

<main class="auth-page">
    <img class="auth-bg"  src="{{ asset('frontend/images/login_bg.jpg') }}" alt="Background Image">

    <div class="auth-intro">
        <a class="auth-brand" href="{{ route('login') }}">
        <i  class="fas fa-layer-group text-warning" aria-hidden="true"></i>
        <span>{{ config('app.name', 'TeachYou') }}</span>
        </a>
        <p class="auth-welcome-head">Welcome to TeachYou</p>
        <p class="auth-headline">Connect, share ideas, and learn together in one place.</p>
    </div>

    <section class="auth-card">
        <h1 class="auth-heading">Sign in</h1>
        <p class="auth-subtitle">Enter your details to continue.</p>

        @if (session('success'))
            <div class="alert app-alert app-alert-success app-alert-dismissible fade show small" role="alert">
                 <i class="fas fa-check-circle me-1"  aria-hidden="true"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error') || $errors->any()) 
            <div class="alert app-alert app-alert-danger app-alert-dismissible fade show small" role="alert">
                <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') ?: $errors->first() }}
                 <button  type="button" class="btn-close"  data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form id="loginForm" action="{{ route('login.submit') }}"  method="POST">
            
         @csrf

            <div class="auth-field-group">
                <label class="auth-field-label" for="login_id">Email or Username <span class="text-danger">*</span></label>
                <input class="auth-field-input" id="login_id" name="login_id" type="text" value="{{ old('login_id') }}" autocomplete="username" required
                 placeholder="Email or Username"> 
            </div>

            <div class="auth-field-group">
                <label class="auth-field-label" for="password">Password <span class="text-danger">*</span></label>
                
                <div class="auth-password-box">
                    <input class="auth-field-input" id="password"  name="password" type="password"
                      autocomplete="current-password" required placeholder="Enter your password">
                        <button class="auth-password-toggle" type="button" aria-label="Toggle Password Visibility">
                              <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                </div>
            </div>

            <div class="auth-login-options">
                
                <label class="auth-remember-check">     
                   <input type="checkbox" name="remember" @checked(old('remember'))>
                    <span>Remember me</span>
                </label>
                <a class="auth-link" href="{{ route('frontend.forgot.password.index') }}">Forgot password?</a>
            </div>

            <div class="auth-status-message mt-2 mb-3" role="alert" aria-live="polite" hidden></div>

            <button class="auth-submit-button" type="submit"> Sign in <i  class="fas fa-arrow-right ms-2" aria-hidden="true"></i></button>
        </form>

        <p class="auth-footer">New here? <a class="auth-link"  href="{{ route('register') }}">Create an account</a></p>
    </section>
    
</main>
@endsection
