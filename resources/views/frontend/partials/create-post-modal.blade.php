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
                    <img src="{{ $user->avatar_url }}" alt="" class="user-avatar avatar-md">
                    <!--<img src="{{ $user->avatar_url }}" alt="" class="tc-avatar tc-avatar--md">-->
                    <div>
                        <strong class="d-block">{{ $user->name }}</strong>
                        <select name="privacy" class="form-select form-select-sm tc-privacy" aria-label="Who can see this post">
                            <option value="public">Everyone</option>
                            <option value="friends">Friends</option>
                            <option value="private">Only me</option>
                        </select>
                    </div>
                </div>

                <div class="position-relative">
                    <textarea id="cpContent" name="content" class="tc-textarea tc-textarea--composer" maxlength="5000"
                              placeholder="What do you have in mind, {{ $user->first_name ?: 'there' }}?"></textarea>

                    <button type="button" class="btn btn-sm tc-create-emoji-btn" aria-label="Open emoji picker">
                        <i class="far fa-smile text-secondary fs-5" title="Insert Emoji"></i>
                    </button>
                </div>

                <p class="tc-tag" id="cpFeelingTag" hidden>
                    <span id="cpFeelingText"></span>
                    <button type="button" id="cpFeelingClear" aria-label="Remove feeling">&times;</button>
                </p>
                <input type="hidden" name="feeling" id="cpFeelingInput" value="">

                <div class="tc-chips" id="cpFeelingBar" hidden>
                    @foreach ($feelings ?? [] as $key => $label)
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
                        <i class="fas fa-images icon-green"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpPickDoc" aria-label="Add document" title="Document (PDF, Word, PowerPoint, Excel)">
                        <i class="fas fa-file-lines icon-blue"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpToggleFeeling" aria-label="Add feeling" title="Feeling">
                        <i class="fas fa-face-laugh icon-orange"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="cpToggleLocation" aria-label="Check in" title="Check in">
                        <i class="fas fa-location-dot icon-rose"></i>
                    </button>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="tc-btn-primary w-100" id="cpSubmit" disabled>Post</button>
            </div>
        </form>
    </div>
</div>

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