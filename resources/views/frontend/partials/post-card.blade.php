@php
    $media          = $post['media'];
    $shown          = array_slice($media, 0, 4);
    $extra          = count($media) - 4;
    $audienceIcon   = ['public' => 'fa-earth-asia', 'friends' => 'fa-user-group', 'private' => 'fa-lock'][$post['audience']] ?? 'fa-earth-asia';
    $profilePicture = !empty($post['avatar']) ? $post['avatar'] : asset('frontend/images/default-avatar.svg');

    $reactionMeta = [
        'like'  => ['label' => 'Like',  'class' => 'is-reaction-like'],
        'love'  => ['label' => 'Love',  'class' => 'is-reaction-love'],
        'haha'  => ['label' => 'Haha',  'class' => 'is-reaction-haha'],
        'wow'   => ['label' => 'Wow',   'class' => 'is-reaction-wow'],
        'sad'   => ['label' => 'Sad',   'class' => 'is-reaction-sad'],
        'angry' => ['label' => 'Angry', 'class' => 'is-reaction-angry'],
    ];

    $userReaction   = $post['user_reaction'] ?? null;
    $activeMeta     = ($userReaction && isset($reactionMeta[$userReaction])) ? $reactionMeta[$userReaction] : null;
    $likesCount     = (int) ($post['likes'] ?? 0);
    $reactionCounts = $post['reaction_counts'] ?? [];
    $topReactions   = $post['top_reactions'] ?? [];
    if (empty($topReactions) && $likesCount > 0) {
        $topReactions = ['like'];
    }
@endphp

<!--{{-- <article class="tc-card tc-post" id="post-{{ $post['id'] }}" data-post-id="{{ $post['id'] }}" data-like-url="{{ route('post.like') }}" data-likes-data-url="{{ route('post.likes.data', ['id' => $post['id']]) }}" data-update-url="{{ route('post.update') }}" data-delete-url="{{ route('post.destroy', $post['id']) }}"> --}}-->
<!--<article class="tc-card tc-post" id="post-{{ $post['id'] }}" data-post-id="{{ $post['id'] }}" data-delete-url="{{ route('post.destroy', $post['id']) }}" data-update-url="{{ route('post.update', $post['id']) }}" data-privacy="{{ $post['audience'] ?? 'public' }}">-->
<article class="app-card feed-post" id="post-{{ $post['id'] }}"
         data-post-id="{{ $post['id'] }}"
         data-like-url="{{ route('post.like') }}"
         data-likes-data-url="{{ route('post.likes.data', ['id' => $post['id']]) }}"
         data-delete-url="{{ route('post.destroy', $post['id']) }}"
         data-update-url="{{ route('post.update', $post['id']) }}"
         data-privacy="{{ $post['audience'] ?? 'public' }}"
         data-user-reaction="{{ $userReaction ?? '' }}"
         data-reaction-counts='@json($reactionCounts)'>
    <header class="tc-post__head">
        <img src="{{ $profilePicture }}" alt="{{ $post['author'] ?? 'User' }}" class="user-avatar avatar-md" loading="lazy">
        <!--<img src="{{ $profilePicture }}" alt="{{ $post['author'] ?? 'User' }}" class="tc-avatar tc-avatar--md" loading="lazy">-->
        <div class="tc-post__who">
            <a href="#" class="tc-post__name">{{ $post['author'] }}</a>
            @if (!empty($post['feeling']))
                <span class="tc-post__tag">is {{ $post['feeling'] }}</span>
            @endif
            <div class="tc-post__meta d-flex align-items-center gap-1">
                <span>{{ $post['time'] }}</span>
                <span class="text-muted">&middot;</span>
                
                <!-- PRIVACY DROPDOWN (Hidden HTML for JS Editor) -->
                @if(isset($post['author_id']) && $post['author_id'] == auth()->id())
                    <div class="dropdown tc-inline-privacy-dropdown d-inline-block">
                        <button type="button" class="btn btn-link p-0 border-0 text-muted text-decoration-none d-inline-flex align-items-center" data-bs-toggle="dropdown" aria-expanded="false" title="Change privacy">
                            <i class="fas {{ $audienceIcon }} tc-privacy-display"></i>
                        </button>
                        <ul class="dropdown-menu tc-privacy-menu shadow-sm" style="font-size: 0.85rem; min-width: 140px;">
                            <li><a class="dropdown-item d-flex align-items-center {{ ($post['audience'] ?? 'public') === 'public' ? 'active' : '' }}" href="#" data-privacy-val="public"><i class="fas fa-earth-asia me-2"></i>Public</a></li>
                            <li><a class="dropdown-item d-flex align-items-center {{ ($post['audience'] ?? 'public') === 'friends' ? 'active' : '' }}" href="#" data-privacy-val="friends"><i class="fas fa-user-group me-2"></i>Friends</a></li>
                            <li><a class="dropdown-item d-flex align-items-center {{ ($post['audience'] ?? 'public') === 'private' ? 'active' : '' }}" href="#" data-privacy-val="private"><i class="fas fa-lock me-2"></i>Only me</a></li>
                        </ul>
                    </div>
                @else
                    <i class="fas {{ $audienceIcon }} tc-privacy-display" title="{{ ucfirst($post['audience'] ?? 'public') }}"></i>
                @endif
                
                <!-- EDITED TAG (Persisted from backend) -->
                <span class="tc-post__edited-tag text-muted ms-1 {{ isset($post['is_edited']) && $post['is_edited'] ? '' : 'd-none' }}" style="font-size: 0.75rem;" title="This post has been edited">
                    &middot; Edited
                </span>

                @if (!empty($post['location']))
                    <span class="ms-1 text-muted">&middot; <i class="fas fa-location-dot text-danger"></i> {{ $post['location'] }}</span>
                @endif
            </div>
        </div>
        <div class="dropdown">
            <button type="button" class="tc-icon-btn tc-icon-btn--plain" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Post options">
                <i class="fas fa-ellipsis"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end tc-menu tc-menu--post">
                <!-- Save Post sabko dikhega -->
                <button type="button" class="dropdown-item" data-action="save">
                    <i class="far fa-bookmark"></i> Save post
                </button>
                
                <!-- CONDITION: Agar post current user ki hai, tabhi Edit/Delete dikhao -->
                @if(isset($post['author_id']) && $post['author_id'] == auth()->id())
                    <button type="button" class="dropdown-item" data-action="edit-post">
                        <i class="far fa-edit"></i> Edit Post
                    </button>
                    <button type="button" class="dropdown-item text-danger" data-action="delete-post">
                        <i class="far fa-trash-alt"></i> Delete Post
                    </button>
                @else
                    <!-- Dusre users ko sirf Report ka option dikhega -->
                    <button type="button" class="dropdown-item" data-action="report">
                        <i class="far fa-flag"></i> Report post
                    </button>
                @endif
            </div>
        </div>
    </header>

    <div class="tc-post__body mt-2">
        @php
            $rawCaption = $post['text'] ?? '';
            $escapedCaption = e($rawCaption);
            $linkedCaption = preg_replace_callback('/(https?:\/\/[^\s]+|(?:www\.)?[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}[^\s]*)/i', function($matches) {
                $url = $matches[1];
                $href = (strpos($url, 'http') !== 0) ? 'https://' . $url : $url;
                return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">' . $url . '</a>';
            }, $escapedCaption);
        @endphp
        {{-- @php
            $rawCaption = $post['text'] ?? '';
            $escapedCaption = e($rawCaption);
            $linkedCaption = preg_replace('/(https?:\/\/[^\s]+)/', '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">$1</a>', $escapedCaption);
        @endphp --}}
        
        <div class="tc-post__text mb-2" data-raw-text="{{ $rawCaption }}" {!! empty($rawCaption) ? 'style="display:none;"' : '' !!}>
            {!! nl2br($linkedCaption) !!}
        </div>
        <button type="button" class="tc-post__more" data-action="more" hidden>See more</button>
    </div>
    
    @if (count($media))
        <div class="tc-media tc-media--{{ count($shown) }}" data-media='@json($media)'>
            @foreach ($shown as $item)
                <div class="tc-media__item" data-media-index="{{ $loop->index }}" style="cursor: pointer;">
                    @if ($item['type'] === 'video')
                        <video src="{{ $item['url'] }}" controls controlsList="nodownload" preload="metadata"></video>
                    @else
                        <img src="{{ $item['url'] }}" alt="" loading="lazy">
                    @endif
                    @if ($loop->last && $extra > 0)
                        <span class="tc-media__more">+{{ $extra }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif


    {{-- Document View in feed --}}
    @if (!empty($post['document']))
        <!-- Yahan se inline <style> hata diya gaya hai -->
        <div class="tc-pdf-viewer border rounded mt-2 overflow-hidden position-relative tc-pdf-hover-area" data-pdf-url="{{ $post['document']['url'] }}">
            
            <!-- PDF Header (tc-pdf-controls add kiya taaki sirf hover par dikhe) -->
            <div class="tc-pdf-header tc-pdf-controls position-absolute top-0 start-0 w-100 d-flex justify-content-between align-items-center text-white px-3 py-2" style="font-size: 0.85rem; z-index: 15; background: linear-gradient(180deg, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0) 100%); opacity: 0; transition: opacity 0.3s ease;">
                <div class="text-truncate me-2 fw-semibold">
                    <i class="fas fa-file-pdf text-danger me-2"></i>
                    {{ $post['document']['name'] }}
                </div>
                <div class="text-nowrap text-white-50 small fw-bold">
                    <span class="tc-pdf-current">1</span> / <span class="tc-pdf-total">...</span>
                </div>
            </div>

            <!-- PDF Body (Render Area) -->
            <!-- min-height 500px set kiya taaki vertical space mile -->
            <div class="tc-pdf-body bg-light d-flex justify-content-center align-items-center" style="min-height: 500px; position: relative;">
                
                <!-- Loader while PDF.js renders -->
                <div class="spinner-border text-secondary js-pdf-loader position-absolute" role="status" style="width: 2rem; height: 2rem; z-index: 5;">
                    <span class="visually-hidden">Loading...</span>
                </div>

                <!-- Navigation Controls (Hover only) -->
                <!-- Pura container hi clickable hoga modal kholne ke liye, in buttons ka action JS handle karega -->
                <button type="button" class="tc-pdf-prev tc-pdf-controls position-absolute start-0 top-50 translate-middle-y ms-2 btn btn-dark rounded-circle shadow border-0" style="opacity: 0; z-index: 20; transition: opacity 0.3s ease;"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="tc-pdf-next tc-pdf-controls position-absolute end-0 top-50 translate-middle-y me-2 btn btn-dark rounded-circle shadow border-0" style="opacity: 0; z-index: 20; transition: opacity 0.3s ease;"><i class="fas fa-chevron-right"></i></button>
                
                <!-- Fullscreen Toggle Button (Hover only) - This triggers the modal -->
                <button type="button" class="tc-pdf-fullscreen tc-pdf-controls position-absolute bottom-0 end-0 m-2 btn btn-dark btn-sm rounded shadow border-0" style="opacity: 0; z-index: 20; transition: opacity 0.3s ease;" title="Expand" data-bs-toggle="modal" data-bs-target="#pdfModal-{{ $post['id'] }}"><i class="fas fa-expand fs-icon"></i></button>

                <!-- Canvas Wrapper -->
                <div class="tc-pdf-canvas-wrapper w-100 h-100 d-flex justify-content-center align-items-start pt-2 overflow-hidden position-relative" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#pdfModal-{{ $post['id'] }}">
                    <!-- Object-fit contain ensures margins are preserved -->
                    <canvas class="tc-pdf-canvas shadow-sm" style="max-width: 95%; max-height: 480px; display: none; object-fit: contain;"></canvas>
                </div>
            </div>
        </div>

        <!-- CUSTOM PDF VIEWER MODAL (Unchanged from previous step, it was perfect) -->
        <div class="modal fade tc-pdf-modal" id="pdfModal-{{ $post['id'] }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content bg-dark border-0">
                    <div class="modal-header border-bottom-0 py-2 d-flex justify-content-between align-items-center bg-black">
                        <h6 class="modal-title text-white text-truncate mb-0" style="max-width: 80%;">
                            <i class="fas fa-file-pdf text-danger me-2"></i>{{ $post['document']['name'] }}
                        </h6>
                        <div class="d-flex gap-2">
                            {{-- <a href="{{ $post['document']['url'] }}" download="{{ $post['document']['name'] }}" class="btn btn-sm btn-outline-light" title="Download">
                                <i class="fas fa-download"></i>
                            </a> --}}
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                    <div class="modal-body p-0" style="height: 85vh;">
                        <iframe src="{{ $post['document']['url'] }}" width="100%" height="100%" style="border: none;"></iframe>
                    </div>
                </div>
            </div>
        </div>
    @endif
    
    <div class="tc-post__stats">
        <button type="button" class="tc-reactions-summary is-clickable" data-action="show-likes" data-count="{{ $likesCount }}" aria-label="View reactions">
            <span class="tc-reaction-stack">
                @foreach ($topReactions as $rType)
                    @if (isset($reactionMeta[$rType]))
                        <span class="tc-reaction-badge" title="{{ $reactionMeta[$rType]['label'] }}">
                            <span class="tc-fb-rx tc-fb-rx--{{ $rType }}"></span>
                        </span>
                    @endif
                @endforeach
            </span>
            <span class="js-like-count" data-count="{{ $likesCount }}">{{ $likesCount }}</span>
        </button>
        <span class="tc-post__stats-right">{{ $post['comments_count'] }} comments &middot; {{ $post['shares'] }} shares</span>
    </div>

    <div class="tc-post__actions">
        <button type="button"
                class="tc-act js-like-btn {{ $activeMeta ? 'is-liked ' . $activeMeta['class'] : '' }}"
                data-action="like"
                aria-pressed="{{ $activeMeta ? 'true' : 'false' }}">
            <span class="js-like-icon">
                @if ($activeMeta)
                    <span class="tc-fb-rx tc-fb-rx--{{ $userReaction }} tc-fb-rx--btn"></span>
                @else
                    <i class="far fa-thumbs-up"></i>
                @endif
            </span>
            <span class="js-like-label">{{ $activeMeta ? $activeMeta['label'] : 'Like' }}</span>
        </button>
        <button type="button" class="tc-act" data-action="comment"><i class="far fa-comment"></i> Comment</button>
        <button type="button" class="tc-act" data-action="share"><i class="far fa-share-from-square"></i> Share</button>
    </div>

    <div class="tc-post__comments" hidden>
        @foreach ($post['comments'] as $comment)
            <div class="tc-comment">
                <img src="{{ $comment['avatar'] }}" alt="" class="user-avatar avatar-xs" loading="lazy">
                <!--<img src="{{ $comment['avatar'] }}" alt="" class="tc-avatar tc-avatar--xs" loading="lazy">-->
                <div>
                    <div class="tc-comment__bubble">
                        <strong>{{ $comment['author'] }}</strong>
                        <p>{{ $comment['text'] }}</p>
                    </div>
                    <small class="tc-comment__time">{{ $comment['time'] }}</small>
                </div>
            </div>
        @endforeach

        <form class="tc-comment-form" data-comment-form>
            <input type="text" name="content" maxlength="1000" placeholder="Write a comment..." aria-label="Write a comment" autocomplete="off">
            <button type="submit" aria-label="Send comment"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</article>