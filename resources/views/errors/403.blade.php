@extends('layouts.frontend.guest')

@section('title', '403 - Access Denied')

@section('content')

@php
    // These pages already send logged-in people on to their home / dashboard
    $backUrl = request()->is('admin', 'admin/*') ? route('admin.auth.login') : route('login');
@endphp

<main class="auth-page">
    <img class="auth-bg" src="{{ asset('frontend/images/login_bg.jpg') }}" alt="">

    <div class="auth-intro">
        <a class="auth-brand" href="{{ $backUrl }}">
            <i class="fas fa-layer-group text-warning" aria-hidden="true"></i>
            <span>{{ config('app.name', 'TeachYou') }}</span>
        </a>
        <p class="auth-welcome-head">Error 403</p>
        <p class="auth-headline">This area is off limits.</p>
    </div>

    <section class="auth-card error-card">
        <span class="error-icon"><i class="fas fa-lock" aria-hidden="true"></i></span>
        <h1 class="auth-heading">Access denied</h1>
        <p class="auth-subtitle">You don't have permission to view this page.</p>

        <a class="auth-submit-button error-button" href="{{ $backUrl }}">
            Back to {{ config('app.name', 'TeachYou') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </section>
</main>
@endsection
