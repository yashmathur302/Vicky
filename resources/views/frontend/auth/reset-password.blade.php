@extends('layouts.frontend.guest')

@section('title', 'Reset Password')


@section('content')
<main class="auth-page">
    
    <img class="auth-bg" src="{{ asset('frontend/images/login_bg.jpg') }}" alt="">


   <div class="auth-intro">
    <a class="auth-brand" href="{{ route('login') }}">
         <i class="fas fa-layer-group text-warning" aria-hidden="true"></i>
        <span>{{ config('app.name', 'TeachYou') }}</span>
    </a>
    <p class="auth-welcome-head">Secure Your Account</p>
    <p class="auth-headline">Set a new strong password for your account.</p>
   </div>

    <section class="auth-card">
        
        <h1  class="auth-heading">Create New Password</h1>
        <p class="auth-subtitle">Your new password must be different from previously used passwords.</p>
        
        

        @if (session('error') || $errors->any())
        <div class="alert app-alert app-alert-danger app-alert-dismissible fade show small" role="alert">
            <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') ?: $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        <form id="resetPasswordForm" action="{{ route('frontend.password.reset') }}" method="POST">
            
            @csrf
            
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <input type="hidden" name="logout_all_devices" id="logout_all_devices" value="0">
            <div class="auth-field-group">    
              <label class="auth-field-label" for="password">New Password <span class="text-danger">*</span></label>
                <div class="auth-password-box">
                <input class="auth-field-input" id="password" name="password" type="password"
                       autocomplete="new-password" required placeholder="Min 8 characters" autofocus>
                <button class="auth-password-toggle" type="button" aria-label="Toggle Password Visibility">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
                </div>
                
                <div class="auth-field-hint">   
                     Must contain a capital letter, small letter, number, and special character.
                </div>
            </div>

            <div  class="auth-field-group">
                <label class="auth-field-label" for="password_confirmation">Confirm Password <span class="text-danger">*</span></label>
                <div class="auth-password-box">
                    <input class="auth-field-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Confirm new password">
                    <button class="auth-password-toggle" type="button"  aria-label="Toggle Password Visibility">   
                    
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="auth-status-message mt-2 mb-3" role="alert" aria-live="polite" hidden></div>

            <button class="auth-submit-button" type="submit">
           Reset Password
                <i class="fas fa-lock ms-2" aria-hidden="true"></i>
            </button>
            
        </form>
    </section>
    
</main>
@endsection

