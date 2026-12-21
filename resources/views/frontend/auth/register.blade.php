@extends('layouts.frontend.guest')

@section('title', 'Create Account')


@section('content')

<main class="auth-page">
    <img class="auth-bg" src="{{ asset('frontend/images/login_bg.jpg') }}" alt="">
    <div class="auth-intro">
        
    <a class="auth-brand" href="{{ route('login') }}">
         <i class="fas fa-layer-group text-warning" aria-hidden="true"></i>
       <span>{{ config('app.name', 'TeachYou') }}</span>
    </a>
    <p class="auth-welcome-head">Join TeachYou</p>     
    <p class="auth-headline">Build your profile, share posts, and learn together in one place.</p>
    
    </div>

    <section class="auth-card">
        <h1 class="auth-heading">Create an Account</h1>
        <p class="auth-subtitle">Get started with your free account.</p>

        @if (session('error') || $errors->any())
            <div class="alert app-alert app-alert-danger app-alert-dismissible fade show small" role="alert">
            <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') ?: $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form id="registerForm" action="{{ route('register.submit') }}" method="POST">
            
            @csrf

            <div class="auth-field-group">
                <label class="auth-field-label" for="name">Full Name <span class="text-danger">*</span></label>
                <input class="auth-field-input" id="name" name="name" type="text"
                 value="{{ old('name') }}" autocomplete="name" required
                placeholder="Your full name" autofocus>
                
            </div>

            <div class="auth-field-group">
                <label class="auth-field-label" for="username">Username <span class="text-danger">*</span></label>
                <input class="auth-field-input" id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" required placeholder="Choose a username">
            </div>

            <div class="auth-field-group">
                
                <label class="auth-field-label" for="email">Email Address <span class="text-danger">*</span></label>
                  <input class="auth-field-input" id="email" name="email" type="email"
                 value="{{ old('email') }}" autocomplete="email" required
                 placeholder="you@email.com">
            </div>

            <div class="auth-field-group">
                <label class="auth-field-label" for="password">Password <span class="text-danger">*</span></label>
                <div class="auth-password-box">
                   <input class="auth-field-input" id="password" name="password" type="password"
                     autocomplete="new-password" required placeholder="Min 8 characters">     
                         
                    <button class="auth-password-toggle" type="button" aria-label="Toggle Password Visibility">
                        
                        <i class="fas fa-eye" aria-hidden="true"></i>
                        
                    </button>
                </div>
                <div class="auth-field-hint">      
                    Must contain a capital letter, small letter, number, and special character.
                </div>
            </div>

            <div class="auth-field-group">
                <label class="auth-field-label"   for="password_confirmation">Confirm Password 
                 <span class="text-danger">*</span></label>
                <div class="auth-password-box">
                    <input class="auth-field-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Confirm your password">
                        <button class="auth-password-toggle" type="button" aria-label="Toggle Password Visibility">
                             <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                        
                </div>
            </div>

            <div class="auth-register-terms mt-3 mb-4">
                <label class="auth-terms-check" for="terms">
                    <input type="checkbox" name="terms" id="terms" value="1" @checked(old('terms')) required>
                    <span> I agree to the 
                    
                        <a href="#" class="auth-link" data-bs-toggle="modal" data-bs-target="#termsModal">Terms &amp; Conditions</a>
                        <span class="text-danger">*</span> 
                        
                    </span>
                </label>
                
            </div>

            <div  class="auth-status-message mt-2 mb-3" role="alert" aria-live="polite" hidden></div>

            <button class="auth-submit-button"  type="submit">
                  Sign Up    
                <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-footer">Already have an account? <a class="auth-link" href="{{ route('login') }}">Sign In</a></p>
    </section>
    
</main>

@include('frontend.auth.partials.terms-modal')
@endsection

