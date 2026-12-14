<article class="app-card feed-post" id="post-{{ $post['id'] }}"
         data-post-id="{{ $post['id'] }}"
         data-like-url="{{ route('post.like') }}"
         data-likes-data-url="{{ route('post.likes.data', ['id' => $post['id']]) }}"
         data-comments-url="{{ route('post.comments.index', ['postId' => $post['id']]) }}"
         data-comment-store-url="{{ route('post.comments.store', ['postId' => $post['id']]) }}"
         data-comment-action-url="{{ route('post.comments.update', ['commentId' => '__COMMENT_ID__']) }}"
         data-delete-url="{{ route('post.destroy', $post['id']) }}"
         data-update-url="{{ route('post.update', $post['id']) }}"
         data-privacy="{{ $post['audience'] }}"
         data-user-reaction="{{ $post['user_reaction'] }}"
         data-reaction-counts='@json($post['reaction_counts'])'>

    <header class="tc-post__head">
        <img src="{{ $post['avatar'] }}" alt="{{ $post['author'] }}" class="user-avatar avatar-md" loading="lazy">

        <div class="tc-post__who">
            <a href="#" class="tc-post__name">{{ $post['author'] }}</a>

            @if (!empty($post['feeling']))
                <span class="tc-post__tag">is {{ $post['feeling'] }}</span>
            @endif

            <div class="tc-post__meta d-flex align-items-center gap-1">
                <span>{{ $post['time'] }}</span>
                <span class="text-muted">&middot;</span>

                @if ($post['is_owner'])
                    <div class="dropdown tc-inline-privacy-dropdown d-inline-block">
                        <button type="button"
                                class="btn btn-link p-0 border-0 text-muted text-decoration-none d-inline-flex align-items-center"
                                data-bs-toggle="dropdown" aria-expanded="false" title="Change privacy">
                            <i class="fas {{ $post['audience_icon'] }} tc-privacy-display"></i>
                        </button>

                        <ul class="dropdown-menu tc-privacy-menu shadow-sm">
                            @foreach ($post['privacy_options'] as $value => $option)
                                <li>
                                    <a @class(['dropdown-item d-flex align-items-center', 'active' => $post['audience'] === $value])
                                       href="#" data-privacy-val="{{ $value }}">
                                        <i class="fas {{ $option['icon'] }} me-2"></i>{{ $option['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <i class="fas {{ $post['audience_icon'] }} tc-privacy-display" title="{{ $post['audience_title'] }}"></i>
                @endif

                <span @class(['tc-post__edited-tag text-muted ms-1', 'd-none' => !$post['is_edited']]) title="This post has been edited">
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
                <button type="button" class="dropdown-item" data-action="save">
                    <i class="far fa-bookmark"></i> Save post
                </button>

              
                  
            </div>
        </div>
    </header>

    <div class="tc-post__body mt-2">
        <div class="tc-post__text mb-2"
             data-raw-text="{{ $post['raw_caption'] }}"
             @if ($post['raw_caption'] === '') style="display: none;" @endif>
            {!! $post['linked_caption'] !!}
        </div>
        <button type="button" class="tc-post__more" data-action="more" hidden>See more</button>
    </div>

    @if (!empty($post['shown_media']))
        <div class="tc-media tc-media--{{ count($post['shown_media']) }}" data-media='@json($post['media'])'>
            @foreach ($post['shown_media'] as $item)
                <div class="tc-media__item" data-media-index="{{ $loop->index }}">
                    @if ($item['type'] === 'video')
                        <video src="{{ $item['url'] }}" controls controlsList="nodownload" preload="metadata"></video>
                    @else
                        <img src="{{ $item['url'] }}" alt="" loading="lazy">
                    @endif

                    @if ($loop->last && $post['extra_media_count'] > 0)
                        <span class="tc-media__more">+{{ $post['extra_media_count'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @includeWhen(!empty($post['document']), 'frontend.partials.post-pdf', [
        'postId'   => $post['id'],
        'document' => $post['document'],
    ])

    <div class="tc-post__stats">
        <button type="button" class="tc-reactions-summary is-clickable" data-action="show-likes" data-count="{{ $post['likes'] }}" aria-label="View reactions">
            <span class="tc-reaction-stack">
                @foreach ($post['top_reactions'] as $badge)
                    <span class="tc-reaction-badge" title="{{ $badge['label'] }}">
                        <span class="tc-fb-rx tc-fb-rx--{{ $badge['type'] }}"></span>
                    </span>
                @endforeach
            </span>
            <span class="js-like-count" data-count="{{ $post['likes'] }}">{{ $post['likes'] }}</span>
        </button>
        <span class="tc-post__stats-right">
            <span class="js-comment-count">{{ $post['comments_count'] }}</span> comments &middot; {{ $post['shares'] }} shares
        </span>
    </div>

    <div class="tc-post__actions">
        <button type="button"
                @class([
                    'tc-act js-like-btn',
                    'is-liked ' . ($post['active_reaction']['class'] ?? '') => $post['active_reaction'] !== null,
                ])
                data-action="like"
                aria-pressed="{{ $post['active_reaction'] ? 'true' : 'false' }}">
            <span class="js-like-icon">
                @if ($post['active_reaction'])
                    <span class="tc-fb-rx tc-fb-rx--{{ $post['active_reaction']['type'] }} tc-fb-rx--btn"></span>
                @else
                    <i class="far fa-thumbs-up"></i>
                @endif
            </span>
            <span class="js-like-label">{{ $post['active_reaction']['label'] ?? 'Like' }}</span>
        </button>

        <button type="button" class="tc-act" data-action="comment"><i class="far fa-comment"></i> Comment</button>
        <button type="button" class="tc-act" data-action="share"><i class="far fa-share-from-square"></i> Share</button>
    </div>

    <div class="tc-post__comments" data-comments-box hidden>
        <div class="tc-comments-list" data-comments-list></div>
        <div class="tc-comments-load-more-wrap" data-comments-load-more-wrap hidden>
            <button type="button" class="tc-comments-load-more" data-comments-load-more aria-label="View more comments" hidden>+</button>
        </div>
        <form class="tc-comment-form" data-comment-form>
            <div class="tc-comment-emojis" aria-label="Add an emoji">
                @foreach (['😊', '❤️', '😂', '😮', '😢', '👍'] as $emoji)
                    <button type="button" data-comment-emoji="{{ $emoji }}" aria-label="Add {{ $emoji }}">{{ $emoji }}</button>
                @endforeach
            </div>
            <div class="tc-comment-form__row">
                <input type="text" name="content" maxlength="1000" placeholder="Write a comment..." aria-label="Write a comment" autocomplete="off" required>
                <button type="button" class="tc-comment-cancel" data-comment-cancel aria-label="Cancel comment"><i class="fas fa-xmark"></i></button>
                <button type="submit" aria-label="Send comment"><i class="fas fa-paper-plane"></i></button>
            </div>
        </form>
        <small class="tc-comment-error" data-comment-error hidden></small>
    </div>
</article>