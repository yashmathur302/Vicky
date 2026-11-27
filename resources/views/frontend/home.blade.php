@extends('layouts.frontend.main')

@section('title', 'Feed | ' . config('app.name', 'TeachYou'))

@section('content')
<!--feed Section -->
<div class="feed-layout">
    
    <section class="feed-main" aria-label="Feed">
        
        @include('frontend.partials.stories')

        <div class="app-card  post-composer">
            <div class="composer-top">
                <img src="{{ $user->avatar_url }}" alt="" class="user-avatar avatar-sm">
                <button type="button" class="composer-trigger" data-bs-toggle="modal" 
                    data-bs-target="#createPostModal"> What do you have in mind, {{ $user->first_name ?: 'there' }}?
                 </button> 
            </div>

            <div class="composer-actions">
                <button  type="button" class="composer-action-btn" 
                    data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-images icon-green"></i> Photo / Video 
                </button>
                <button type="button"  class="composer-action-btn" data-bs-toggle="modal" 
                     data-bs-target="#createPostModal">
                    <i class="fas fa-file-lines icon-blue"></i>Document
                </button>
                <button type="button" class="composer-action-btn" data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-face-laugh icon-orange"></i> Feeling
                </button>
            </div>
        </div>

        <div id="feedList"  data-url="{{ route('feed.load') }}"  data-login-url="{{ route('login') }}"></div>
        <div id="feedSkeletons"  aria-hidden="true"></div>
        <div class="feed-status-msg"  id="feedMsg" role="status" hidden></div>
        <div id="feedSentinel"  aria-hidden="true"></div>
    </section>

    @include('frontend.partials.sidebar-right')
</div>

<template id="feedSkeleton">
    <div class="app-card feed-post post-skeleton">
        <div  class="skeleton-header">
            <span class="skeleton-avatar"></span>
            <span class="skeleton-meta"><i></i><i></i></span>
        </div>
         <span class="skeleton-line"></span>
        <span class="skeleton-line skeleton-line-short"></span>
        <span class="skeleton-media"></span>
    </div>
</template>

@include('frontend.partials.create-post-modal')
@include('frontend.partials.media-modal')
@include('frontend.partials.post-likes-modal')
@endsection