@extends('layouts.frontend.guest')

@section('title', 'Report Activity')


@section('content')
<main class="auth-page">
 <img class="auth-bg" src="{{ asset('frontend/images/login_bg.jpg') }}" alt="">

    <div  class="auth-intro">
     <a class="auth-brand" href="{{ route('login') }}">
         
             <i class="fas fa-layer-group text-warning" aria-hidden="true"></i>
             <span>{{ config('app.name', 'TeachYou') }}</span>
     </a>
     <p class="auth-welcome-head">Security Incident</p>
     <p class="auth-headline">Help us protect your account from suspicious access.</p>
    </div>

    <section class="auth-card">
        <h4>{{ $contextMeta['heading'] ?? 'Report Unauthorized Activity' }}</h4>
        <p class="text-muted">{{ $contextMeta['description'] ?? '' }}</p>
        {{-- <h1 class="auth-heading">Report Request</h1>  --}}
        {{-- <p class="auth-subtitle">Did not request a password reset? Describe what happened and our team will investigate.</p> --}}

       @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show small" role="alert">
            <i class="fas fa-check-circle me-1" aria-hidden="true"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
       @endif

       @if (session('error') || $errors->any())
        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
            <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') ?: $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
       @endif

        <form id="accountReportForm" action="{{ route('account.report.submit') }}" method="POST">
            
            @csrf
            
            <input  type="hidden" name="user_id" value="{{ $user->id }}">
             <input type="hidden" name="hash" value="{{ $hash }}">
             <input type="hidden" name="source" value="{{ $source }}">
            <input type="hidden" name="report_context" value="{{ $reportContext }}">
            <input type="hidden" name="integrity_token" value="{{ $integrityToken }}">

            <div class="field-group">
                
                <label class="field-label" for="account_email">Account Email</label>
                <input class="field-input" id="account_email" type="text" value="{{ $user->email }}" disabled>
            </div>

            <div class="field-group">
                <label class="field-label" for="description">Incident Description <span class="text-danger">*</span></label>
                <textarea class="field-input" id="description" name="description" rows="4" required
                placeholder="Tell us what you noticed (e.g. I did not request this password reset email, unknown IP attempt)...">{{ old('description') }}</textarea>
            </div>

            <div class="auth-status-msg mt-2 mb-3" role="alert" aria-live="polite"   style="display: none;"></div>

            <button class="submit-btn submit-btn-danger"  type="submit">
              Submit Report
                  <i class="fas fa-shield-alt ms-2" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-footer mt-4"><a class="form-link" href="{{ route('login') }}">Back to Sign In</a></p>
        
    </section>
</main>

@endsection

