<article  class="app-card feed-post" id="post-{{ $post['id'] }}" data-post-id="{{ $post['id'] }}"
 data-like-url="{{ route('post.like') }}"
 data-likes-data-url="{{ route('post.likes.data', ['id' => $post['id']]) }}"
 data-comments-url="{{ route('post.comments.index', ['postId' => $post['id']]) }}"
   data-comment-store-url="{{ route('post.comments.store', ['postId' => $post['id']]) }}"
  data-comment-action-url="{{ route('post.comments.update', ['commentId' => '__COMMENT_ID__']) }}"
 data-comment-reactions-url="{{ route('post.comments.reactions', ['commentId' => '__COMMENT_ID__']) }}"
  data-delete-url="{{ route('post.destroy', $post['id']) }}"
 data-update-url="{{ route('post.update', $post['id']) }}"
 data-privacy="{{ $post['audience'] }}"
  data-user-reaction="{{ $post['user_reaction'] }}"
 data-reaction-counts='@json($post['reaction_counts'])'>

    <header class="post-header">
        <img src="{{ $post['avatar'] }}" alt="{{ $post['author'] }}" class="user-avatar avatar-md" loading="lazy">

        <div class="post-author">
            <a href="#" class="post-author-name">{{ $post['author'] }}</a>

            @if (!empty($post['feeling']))
                <span class="post-tag">is {{ $post['feeling'] }}</span>
            @endif

            <div class="post-meta d-flex align-items-center gap-1">
                @if (!empty($post['time_iso']))
                <time class="post-time"
                          datetime="{{ $post['time_iso'] }}"
                          title="{{ $post['time_title'] }}"
                          data-live-time>{{ $post['time'] }}</time>
                @else
                <span>{{ $post['time'] }}</span>
                @endif
                {{-- <span>{{ $post['time'] }}</span> --}}
                <span class="text-muted">&middot;</span>

                @if ($post['is_owner'])
                    <div class="dropdown post-privacy-dropdown d-inline-block">
                        <button type="button"
                                class="btn btn-link p-0 border-0 text-muted text-decoration-none d-inline-flex align-items-center"
                                data-bs-toggle="dropdown" aria-expanded="false" title="Change privacy">
                            <i class="fas {{ $post['audience_icon'] }} post-privacy-icon"></i>
                        </button>

                        <ul class="dropdown-menu post-privacy-menu shadow-sm">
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
                    <i class="fas {{ $post['audience_icon'] }} post-privacy-icon" title="{{ $post['audience_title'] }}"></i>
                @endif

                <span @class(['post-edited-tag text-muted ms-1', 'd-none' => !$post['is_edited']]) title="This post has been edited">
                    &middot; Edited
                </span>

                @if (!empty($post['location']))
                    <span class="ms-1 text-muted">&middot; <i class="fas fa-location-dot text-danger"></i> {{ $post['location'] }}</span>
                @endif
            </div>
        </div>

        <div class="dropdown">
            <button type="button" class="icon-btn icon-btn-plain" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Post options">
                <i class="fas fa-ellipsis"></i>
            </button>

            <div class="dropdown-menu dropdown-menu-end app-menu app-menu-post">
                <button type="button" class="dropdown-item" data-action="save">
                    <i class="far fa-bookmark"></i> Save post
                </button>

                @if ($post['is_owner'])
                    <button type="button" class="dropdown-item" data-action="edit-post">
                        <i class="far fa-edit"></i> Edit Post
                    </button>
                    <button type="button" class="dropdown-item text-danger" data-action="delete-post">
                        <i class="far fa-trash-alt"></i> Delete Post
                    </button>
                @else
                    <button type="button" class="dropdown-item" data-action="report">
                        <i class="far fa-flag"></i> Report post
                    </button>
                @endif
            </div>
        </div>
    </header>

    <div class="post-body mt-2">
        <div class="post-text mb-2"
             data-raw-text="{{ $post['raw_caption'] }}"
             @if ($post['raw_caption'] === '') style="display: none;" @endif>
            {!! $post['linked_caption'] !!}
        </div>
        <button type="button" class="post-read-more" data-action="more" hidden>See more</button>
    </div>

    @if (!empty($post['shown_media']))
        <div class="post-media post-media-{{ count($post['shown_media']) }}" data-media='@json($post['media'])'>
            @foreach ($post['shown_media'] as $item)
                <div class="post-media-item" data-media-index="{{ $loop->index }}">
                    @if ($item['type'] === 'video')
                        <video src="{{ $item['url'] }}" controls controlsList="nodownload" preload="metadata"></video>
                    @else
                        <img src="{{ $item['url'] }}" alt="" loading="lazy">
                    @endif

                    @if ($loop->last && $post['extra_media_count'] > 0)
                        <span class="post-media-more">+{{ $post['extra_media_count'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @includeWhen(!empty($post['document']), 'frontend.partials.post-pdf', [
        'postId'   => $post['id'],
        'document' => $post['document'],
    ])

    <div class="post-stats">
        <button type="button" class="reaction-summary is-clickable" data-action="show-likes" data-count="{{ $post['likes'] }}" aria-label="View reactions">
            <span class="reaction-stack">
                @foreach ($post['top_reactions'] as $badge)
                    <span class="reaction-badge" title="{{ $badge['label'] }}">
                        <span class="reaction-icon reaction-icon-{{ $badge['type'] }}"></span>
                    </span>
                @endforeach
            </span>
            <span class="js-like-count" data-count="{{ $post['likes'] }}">{{ $post['likes'] }}</span>
        </button>
        <span class="post-stats-right">
            <button type="button" class="post-comment-count" data-action="show-comments" aria-label="View comments">
                <span class="js-comment-count">{{ $post['comments_count'] }}</span> comments
            </button> &middot; {{ $post['shares'] }} shares
        </span>
    </div>

    <div class="post-actions">
        <button type="button"
                @class([
                    'post-action-btn js-like-btn',
                    'is-liked ' . ($post['active_reaction']['class'] ?? '') => $post['active_reaction'] !== null,
                ])
                data-action="like"
                aria-pressed="{{ $post['active_reaction'] ? 'true' : 'false' }}">
            <span class="js-like-icon">
                @if ($post['active_reaction'])
                    <span class="reaction-icon reaction-icon-{{ $post['active_reaction']['type'] }} reaction-icon-btn"></span>
                @else
                    <i class="far fa-thumbs-up"></i>
                @endif
            </span>
            <span class="js-like-label">{{ $post['active_reaction']['label'] ?? 'Like' }}</span>
        </button>

        <button type="button" class="post-action-btn" data-action="comment"><i class="far fa-comment"></i> Comment</button>
        <button type="button" class="post-action-btn" data-action="share"><i class="far fa-share-from-square"></i> Share</button>
    </div>

    <div class="post-comments" data-comments-box hidden>
        <div class="comment-list" data-comments-list></div>
        <div class="comment-load-more-wrap" data-comments-load-more-wrap hidden>
            <button type="button" class="comment-load-more" data-comments-load-more aria-label="View more comments" hidden>+</button>
        </div>
        <form class="comment-form" data-comment-form>
            <div class="comment-emoji-picker" data-comment-emoji-picker hidden></div>
            <div class="comment-form-row">
                <input type="text" name="content" data-comment-content placeholder="Write a comment..." aria-label="Write a comment" autocomplete="off" required>
                <button type="button" class="comment-emoji-toggle" data-comment-emoji-toggle aria-label="Choose an emoji" title="Choose an emoji"><i class="far fa-smile"></i></button>
                <button type="submit" aria-label="Send comment" disabled><i class="fas fa-paper-plane"></i></button>
            </div>
        </form>
        <small class="comment-error" data-comment-error hidden></small>
    </div>
</article>