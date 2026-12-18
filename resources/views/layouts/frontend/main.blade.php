<!DOCTYPE html>

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'TeachYou'))</title>

    {{-- apply saved theme Before first paint toprevent Dark-mode flash/flickering --}}
    <script>try{var t=localStorage.getItem('edu_theme');if(t==='light'||t==='dark'){document.documentElement.setAttribute('data-bs-theme',t)}}catch(e){}</script>
    

   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('frontend/css/style.css') }}?v={{ filemtime(public_path('frontend/css/style.css')) }}">
     <link rel="preconnect" href="https://fonts.googleapis.com">        
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Color+Emoji&display=swap">

    @stack('styles')
</head>

<body  class="app-body" data-keep-active-url="{{ route('keep.active') }}" 
     data-logout-url="{{ route('logout') }}"
    data-login-url="{{ route('login') }}"  
     data-remembered="{{ request()->hasCookie(auth('web')->getRecallerName()) ? '1' : '0' }}"
    data-idle-seconds="300">

    @include('layouts.frontend.partials.navbar')
    @include('frontend.partials.sidebar-left')

    <main  class="app-main">
        @yield('content')
    </main>

    @include('frontend.partials.chat-widget')

    <script  src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/emoji-mart@latest/dist/browser.js"></script>
    <script src="{{ asset('frontend/js/common.js') }}?v={{ filemtime(public_path('frontend/js/common.js')) }}"></script>
    <script src="{{ asset('frontend/js/theme-session.js') }}?v={{ filemtime(public_path('frontend/js/theme-session.js')) }}"></script>
    <script src="{{ asset('frontend/js/stories.js') }}?v={{ filemtime(public_path('frontend/js/stories.js')) }}"></script>
    <script src="{{ asset('frontend/js/live-time.js') }}?v={{ filemtime(public_path('frontend/js/live-time.js')) }}"></script>
    <script src="{{ asset('frontend/js/pdf-preview.js') }}?v={{ filemtime(public_path('frontend/js/pdf-preview.js')) }}"></script>
    <script src="{{ asset('frontend/js/create-post.js') }}?v={{ filemtime(public_path('frontend/js/create-post.js')) }}"></script>
    <script src="{{ asset('frontend/js/feed.js') }}?v={{ filemtime(public_path('frontend/js/feed.js')) }}"></script>
    <script src="{{ asset('frontend/js/post-actions.js') }}?v={{ filemtime(public_path('frontend/js/post-actions.js')) }}"></script>
    <script src="{{ asset('frontend/js/media-modal.js') }}?v={{ filemtime(public_path('frontend/js/media-modal.js')) }}"></script>
    <script src="{{ asset('frontend/js/reactions.js') }}?v={{ filemtime(public_path('frontend/js/reactions.js')) }}"></script>
    <script src="{{ asset('frontend/js/video.js') }}?v={{ filemtime(public_path('frontend/js/video.js')) }}"></script>
    <script src="{{ asset('frontend/js/main.js') }}?v={{ filemtime(public_path('frontend/js/main.js')) }}"></script>
     
       @stack('scripts')
</body>
     
</html>

