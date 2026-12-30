@extends('layouts.frontend.main')

@section('title', 'Feed | ' . config('app.name', 'TeachYou'))

@section('content')
<!--feed Section -->
<div class="feed-page-layout">
    
    <section class="feed-page-content" aria-label="Feed">
        
        @include('frontend.partials.stories')

        <div class="app-card feed-create-post-card">
            <div class="feed-create-post-header">
                <img src="{{ $user->avatar_url }}" alt="" class="user-avatar avatar-sm">
                <button type="button" class="feed-create-post-prompt" data-bs-toggle="modal"
                    data-bs-target="#createPostModal"> What do you have in mind, {{ $user->name ?: 'there' }}?
                 </button> 
            </div>

            <div class="feed-create-post-options">
                <button type="button" class="feed-create-post-option"
                    data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-images icon-green"></i> Photo / Video 
                </button>
                <button type="button" class="feed-create-post-option" data-bs-toggle="modal"
                     data-bs-target="#createPostModal">
                    <i class="fas fa-file-lines icon-blue"></i>Document
                </button>
                <button type="button" class="feed-create-post-option" data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-face-laugh icon-orange"></i> Feeling
                </button>
            </div>
        </div>

        <div id="feedList"  data-url="{{ route('feed.load') }}"  data-login-url="{{ route('login') }}" data-comment-counts-url="{{ route('post.comments.counts') }}"></div>
        <div id="feedSkeletons"  aria-hidden="true"></div>
        <div class="feed-page-status" id="feedMsg" role="status" hidden></div>
        <div id="feedSentinel"  aria-hidden="true"></div>
    </section>

    @include('frontend.partials.sidebar-right')
</div>

<template id="feedSkeleton">
    <div class="app-card feed-post feed-post-loading-card">
        <div class="feed-post-loading-header">
            <span class="feed-post-loading-avatar"></span>
            <span class="feed-post-loading-details"><i></i><i></i></span>
        </div>
        <span class="feed-post-loading-line"></span>
        <span class="feed-post-loading-line feed-post-loading-line-short"></span>
        <span class="feed-post-loading-media"></span>
    </div>
</template>

@include('frontend.partials.create-post-modal')
@include('frontend.partials.media-modal')
@include('frontend.partials.post-likes-modal')
@endsection