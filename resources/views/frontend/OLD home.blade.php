@extends('layouts.frontend.main')

@section('title', 'Feed | ' . config('app.name', 'TeachYou'))

@php
    $homeUser   = auth()->user();
    $homeName   = $homeUser->name ?? 'there';
    $firstName  = strtok($homeName, ' ');
    // $homeAvatar = asset('frontend/images/default-avatar.svg');
    $homeAvatar = $homeUser->avatar_url;

    $feelings = [
        'happy'     => '😊 Happy',
        'sad'       => '😢 Sad',
        'laughing'  => '😂 Laughing',
        'loved'     => '😍 Loved',
        'excited'   => '🥳 Excited',
        'thoughtful'=> '🤔 Thoughtful',
        'motivated' => '😤 Motivated',
    ];
@endphp

@section('content')
<div class="tc-page">
    <section class="tc-feed-col" aria-label="Feed">

        @include('frontend.partials.stories')

        {{-- Composer --}}
        <div class="tc-card tc-composer">
            <div class="tc-composer__row">
                <img src="{{ $homeAvatar }}" alt="" class="tc-avatar tc-avatar--sm">
                <button type="button" class="tc-composer__input" data-bs-toggle="modal" data-bs-target="#createPostModal">
                    What do you have in mind, {{ $firstName }}?
                </button>
            </div>
            <div class="tc-composer__actions">
                <button type="button" class="tc-composer__action" data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-images tc-ic--green"></i> Photo / Video
                </button>
                <button type="button" class="tc-composer__action" data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-file-lines tc-ic--blue"></i> Document
                </button>
                <button type="button" class="tc-composer__action" data-bs-toggle="modal" data-bs-target="#createPostModal">
                    <i class="fas fa-face-laugh tc-ic--orange"></i> Feeling
                </button>
            </div>
        </div>

        {{-- Posts: feed.js (layout.js) yahan infinite scroll se load karta hai --}}
        <div id="feedList" data-url="{{ route('feed.load') }}" data-login-url="{{ route('login') }}"></div>
        <div id="feedSkeletons" aria-hidden="true"></div>
        <div class="tc-feed-msg" id="feedMsg" role="status" hidden></div>
        <div id="feedSentinel" aria-hidden="true"></div>
    </section>

    @include('frontend.partials.sidebar-right')
</div>

{{-- Loading placeholder (JS isse clone karta hai) --}}
<template id="feedSkeleton">
    <div class="tc-card tc-post tc-skel">
        <div class="tc-skel__row">
            <span class="tc-skel__circle"></span>
            <span class="tc-skel__lines"><i></i><i></i></span>
        </div>
        <span class="tc-skel__bar"></span>
        <span class="tc-skel__bar tc-skel__bar--short"></span>
        <span class="tc-skel__block"></span>
    </div>
</template>

{{-- Create post modal --}}
<div class="modal fade tc-modal" id="createPostModal" tabindex="-1" aria-labelledby="createPostTitle" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="createPostForm" method="POST" action="#" data-action-url="{{ route('post.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="modal-header justify-content-center position-relative">
                <h2 class="modal-title fs-6 fw-semibold" id="createPostTitle">Create post</h2>
                <button type="button" class="btn-close position-absolute end-0 me-3" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="{{ $homeAvatar }}" alt="" class="tc-avatar tc-avatar--md">
                    <div>
                        <strong class="d-block">{{ $homeName }}</strong>
                        <select name="privacy" class="form-select form-select-sm tc-privacy" aria-label="Who can see this post">
                            <option value="public">Everyone</option>
                            <option value="friends">Friends</option>
                            <option value="private">Only me</option>
                        </select>
                    </div>
                </div>

                <!-- WRAPPED FOR EMOJI PICKER -->
                <div class="position-relative">
                    <textarea id="cpContent" name="content" class="tc-textarea" maxlength="5000"
                              placeholder="What do you have in mind, {{ $firstName }}?" style="padding-right: 45px; padding-top: 15px; min-height: 120px; font-family: inherit, 'Noto Color Emoji';"></textarea>
                    
                    <!-- THE FIX: Emoji Button is now strictly at the TOP RIGHT -->
                    <button type="button" class="btn btn-sm position-absolute tc-create-emoji-btn" style="top: 8px; right: 8px; background: transparent; border: none; z-index: 5;" aria-label="Open emoji picker">
                        <i class="far fa-smile text-secondary fs-5" title="Insert Emoji"></i>
                    </button>
                    
                    <!-- YAHAN SE PICKER CONTAINER HATA DIYA GAYA HAI. JS ISE DIRECT BODY ME BANA DEGA -->
                </div>

                <p class="tc-tag" id="cpFeelingTag" hidden>
                    <span id="cpFeelingText"></span>
                    <button type="button" id="cpFeelingClear" aria-label="Remove feeling">&times;</button>
                </p>
                <input type="hidden" name="feeling" id="cpFeelingInput" value="">

                <div class="tc-chips" id="cpFeelingBar" hidden>
                    @foreach ($feelings as $key => $label)
                        <button type="button" class="tc-chip" data-feeling="{{ $key }}" data-label="{{ $label }}">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="tc-location" id="cpLocationRow" hidden>
                    <input type="text" id="cpLocationInput" name="location" class="form-control"
                           maxlength="120" placeholder="Where are you? City, school, venue...">
                </div>

                <div class="tc-thumbs" id="cpThumbs"></div>
                <p class="tc-form-error" id="cpError" role="alert" hidden></p>

                <input type="file" id="cpFiles" name="media[]" multiple hidden
                       accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm">

                <div class="tc-addbar">
                    <span>Add to your post</span>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpPickMedia" aria-label="Add photo or video" title="Photo / Video">
                        <i class="fas fa-images tc-ic--green"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpPickDoc" aria-label="Add document" title="Document (PDF, Word, PowerPoint, Excel)">
                        <i class="fas fa-file-lines tc-ic--blue"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpToggleFeeling" aria-label="Add feeling" title="Feeling">
                        <i class="fas fa-face-laugh tc-ic--orange"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpToggleLocation" aria-label="Check in" title="Check in">
                        <i class="fas fa-location-dot tc-ic--rose"></i>
                    </button>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="tc-btn-primary w-100" id="cpSubmit" disabled>Post</button>
            </div>
        </form>
    </div>
</div>

{{-- Attachment preview (create-post.js se control hota hai) --}}
<div class="tc-lightbox" id="cpLightbox" role="dialog" aria-modal="true" aria-label="Attachment preview" hidden>
    <div class="tc-lightbox__bar">
        <span class="tc-lightbox__title" id="cpLbTitle"></span>
        <span class="tc-lightbox__count" id="cpLbCount"></span>
        <button type="button" class="tc-lightbox__btn" id="cpLbClose" aria-label="Close preview">
            <i class="fas fa-xmark"></i>
        </button>
    </div>
    <button type="button" class="tc-lightbox__btn tc-lightbox__nav tc-lightbox__nav--prev" id="cpLbPrev" aria-label="Previous">
        <i class="fas fa-chevron-left"></i>
    </button>
    <div class="tc-lightbox__stage" id="cpLbStage"></div>
    <button type="button" class="tc-lightbox__btn tc-lightbox__nav tc-lightbox__nav--next" id="cpLbNext" aria-label="Next">
        <i class="fas fa-chevron-right"></i>
    </button>
</div>

{{-- Feed Media Preview Modal (Facebook Style - Theme Aware) --}}
<div class="modal fade tc-modal" id="feedMediaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-centered">
        <!-- background-color me css variable use kiya hai, night mode me dark ho jayega automatically -->
        <div class="modal-content border-0 overflow-hidden" style="height: 90vh; background-color: var(--bs-body-bg);">
            <div class="row g-0 h-100">
                
                <!-- Left: Media Viewer (Always dark background for best media viewing) -->
                <div class="col-lg-8 position-relative d-flex align-items-center justify-content-center h-100" style="background-color: rgba(0,0,0,0.9);">
                    
                    <!-- Close Button -->
                    <button type="button" class="btn-close btn-close-white position-absolute shadow-none" style="top: 15px; left: 15px; z-index: 1050;" data-bs-dismiss="modal" aria-label="Close"></button>
                    
                    <!-- Multi-Image Counter Pill (e.g., 1 / 6) -->
                    <span id="feedMediaCounter" class="badge rounded-pill bg-dark bg-opacity-75 text-white px-3 py-1 position-absolute" style="top: 16px; left: 50%; transform: translateX(-50%); z-index: 1050; font-weight: 500; display: none;"></span>

                    <!-- Expand Button -->
                    <button type="button" id="feedMediaExpandBtn" class="btn btn-link text-white position-absolute shadow-none text-decoration-none" style="top: 10px; right: 15px; z-index: 1050;">
                        <i class="fas fa-expand-alt fs-5"></i>
                    </button>

                    <!-- Slider Arrows -->
                    <button type="button" id="feedMediaPrev" class="btn btn-light position-absolute rounded-circle shadow-sm" style="left: 15px; z-index: 1050; width:40px; height:40px; display: none;">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" id="feedMediaNext" class="btn btn-light position-absolute rounded-circle shadow-sm" style="right: 15px; z-index: 1050; width:40px; height:40px; display: none;">
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <div id="feedMediaContainer" class="w-100 h-100 d-flex align-items-center justify-content-center p-2">
                        <!-- JS injects img or video here -->
                    </div>
                </div>

                <!-- Right: Post Details (Inherits site theme automatically) -->
                <div class="col-lg-4 h-100 d-flex flex-column border-start" id="feedMediaSidebar">
                    <!-- tc-post class zaroori hai taaki andar ka content feed ki tarah format rahe -->
                    <div id="feedMediaDetails" class="p-3 overflow-auto h-100 tc-post">
                        <!-- JS DOM Relocation moves feed elements here -->
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Facebook-Style Post Reactions List Modal --}}
<div class="modal fade tc-modal tc-likes-modal" id="postLikesModal" tabindex="-1" aria-labelledby="postLikesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0 d-flex align-items-center justify-content-between">
                <div class="tc-likes-tabs d-flex align-items-center gap-1 overflow-auto" id="postLikesTabs" role="tablist">
                    <!-- JS injects All + Specific Reaction Tabs here -->
                </div>
                <button type="button" class="btn-close ms-2 flex-shrink-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2" id="postLikesBody" style="min-height: 260px; max-height: 60vh;">
                <!-- JS injects Users List here -->
            </div>
        </div>
    </div>
</div>


@endsection