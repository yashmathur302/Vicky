@extends('layouts.frontend.guest')

@section('title', '404 - Page Not Found')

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
        <p class="auth-welcome-head">Error 404</p>
        <p class="auth-headline">This page has gone missing.</p>
    </div>

    <section class="auth-card error-card">
        <span class="error-icon"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></span>
        <h1 class="auth-heading">Page not found</h1>
        <p class="auth-subtitle">The link may be wrong, or the page may have been removed.</p>

        <a class="auth-submit-button error-button" href="{{ $backUrl }}">
            Back to {{ config('app.name', 'TeachYou') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
        </a>
    </section>
</main>
@endsection
