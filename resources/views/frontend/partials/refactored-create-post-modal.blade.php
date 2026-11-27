<div class="modal fade tc-modal" id="createPostModal" tabindex="-1" aria-labelledby="createPostTitle" aria-hidden="true" data-bs-focus="false">
    
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="createPostForm"  method="POST" action="{{ route('post.store') }}"  enctype="multipart/form-data" novalidate>
            
            @csrf

            <!--CRAETE POST-->
            <div class="modal-header  justify-content-center position-relative">
                 <h2 class="modal-title fs-6 fw-semibold"  id="createPostTitle">Create post</h2>
                <button type="button" class="btn-close position-absolute end-0 me-3" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="{{ $user->avatar_url }}" alt="" class="user-avatar avatar-md">
                    <div>
                        <strong class="d-block">{{ $user->name }}</strong>
                        <!--Privacy-->
                        <select name="privacy" class="form-select form-select-sm post-privacy-select" aria-label="Who can see this post">
                            <option value="public">Everyone</option>
                             <option value="friends">Friends</option>
                            <option value="private">Only me</option>
                        </select>
                    </div>
                </div>

                <div class="position-relative">
                    
                    <textarea id="postContentInput" name="content" class="composer-textarea" maxlength="5000"
                             placeholder="What do you have in mind, {{ $user->first_name ?: 'there' }}?"></textarea> 

                    <button type="button" class="btn btn-sm composer-emoji-btn" aria-label="Open emoji picker" title="Insert Emoji">
                          <i class="far fa-smile text-secondary fs-5"></i>
                    </button>
                </div>

                <p class="feeling-pill" id="selectedFeelingBadge" hidden>
                      <span id="selectedFeelingText"></span>
                     <button type="button" id="clearFeelingBtn" aria-label="Remove feeling">&times;</button>
                </p>
                
                <input type="hidden" name="feeling" id="postFeelingInput" value="">

                <div class="feeling-list" id="feelingOptionsList" hidden>
                    
                        @foreach ($feelings ?? [] as $key => $label)
                             <button type="button" class="feeling-option" 
                                data-feeling="{{ $key }}" data-label="{{ $label }}">{{ $label }}</button>
                        @endforeach
                </div>

                <div class="post-location-field"  id="postLocationWrapper" hidden>
                    <input type="text" id="postLocationInput" name="location" class="form-control"
                          maxlength="120" placeholder="Where are you? City, school, venue...">
                </div>

                <div class="upload-previews" id="postMediaPreviews"></div>
                 <p class="post-form-error" id="postFormError" role="alert" hidden></p>

                <input type="file" id="postMediaInput" name="media[]" multiple hidden  accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm">

                <div class="post-addons-bar">
                    
                    <span>Add to your post</span>
                    
                    <!--all Buttons -->
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain"
                        id="pickMediaBtn" aria-label="Add photo or video"  title="Photo / Video">
                        <i  class="fas fa-images icon-green"></i>
                    </button>
                    
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain" id="pickDocBtn" aria-label="Add document" title="Document (PDF) ">
                        <i class="fas fa-file-lines icon-blue"></i>
                    </button>
                    <button type="button" class="tc-icon-btn tc-icon-btn--plain"  id="toggleFeelingBtn" 
                         aria-label="Add feeling" title="Feeling">
                        <i class="fas fa-face-laugh icon-orange"></i>
                    </button>
                    
                    <button type="button"  class="tc-icon-btn tc-icon-btn--plain" id="toggleLocationBtn" aria-label="Check in" title="Check in">
                        <i class="fas fa-location-dot icon-rose"></i>
                    </button>
                    
                </div>
            </div>
            

            <div class="modal-footer">
                <button type="submit" class="tc-btn-primary w-100" 
                    id="postSubmitBtn" disabled>
                        Post
                </button>
            </div>
        </form>
        
    </div>
</div>

<div class="attachment-lightbox" id="attachmentLightbox" role="dialog" aria-modal="true" aria-label="Attachment preview" hidden>
    
    <div class="lightbox-bar">
        <span  class="lightbox-title" id="lightboxTitle"></span>
        <span class="lightbox-count" id="lightboxCount"></span>
        <button type="button" class="lightbox-btn"  id="lightboxCloseBtn" aria-label="Close preview">
            <i class="fas fa-xmark"></i>
        </button>
    </div>
    
    <button type="button"  class="lightbox-btn lightbox-nav lightbox-prev" id="lightboxPrevBtn" aria-label="Previous">
        <i class="fas fa-chevron-left"></i>
    </button>
    
    <div class="lightbox-stage" id="lightboxStage"></div>
                        
    <button type="button" class="lightbox-btn lightbox-nav lightbox-next" id="lightboxNextBtn" aria-label="Next">
        <i  class="fas fa-chevron-right"></i>
    </button>
</div>