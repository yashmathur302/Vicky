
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

            <div class="field-group">
                <label class="field-label" for="login_id">Email or Username <span class="text-danger">*</span></label>
                <input class="field-input" id="login_id" name="login_id" type="text" value="{{ old('login_id') }}" autocomplete="username" required
                 placeholder="Email or Username"> 
            </div>

            <div class="field-group">
                <label class="field-label" for="password">Password <span class="text-danger">*</span></label>
                
                <div class="password-box">
                    <input class="field-input" id="password"  name="password" type="password"
                      autocomplete="current-password" required placeholder="Enter your password">
                        <button class="password-toggle" type="button" aria-label="Toggle Password Visibility">
                              <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                </div>
            </div>

            <div class="login-options">
                
                <label class="remember-check">     
                   <input type="checkbox" name="remember" @checked(old('remember'))>
                    <span>Remember me</span>
                </label>
                <a class="form-link" href="{{ route('frontend.forgot.password.index') }}">Forgot password?</a>
            </div>

            <div class="auth-status-msg mt-2 mb-3" role="alert" aria-live="polite" style="display: none;"></div>

            <button class="submit-btn" type="submit"> Sign in <i  class="fas fa-arrow-right ms-2" aria-hidden="true"></i></button>
        </form>

        <p class="auth-footer">New here? <a class="form-link"  href="{{ route('register') }}">Create an account</a></p>
    </section>
    
</main>
@endsection
