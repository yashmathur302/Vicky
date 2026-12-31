<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\CommentReaction;
use App\Models\Follower;
use App\Models\Post;
use App\Models\PostComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommentController extends Controller
{
    // Replies sent per comment; the page asks for the next ones with ?offset=
    private const REPLIES_PER_PAGE = 10;

    public function index(Request $request, $postId)
    {
        $post = $this->visiblePost($postId);

        // 10 top-level comments per request; "limit" is used when the page reloads what is already shown
        $limit = min(100, max(10, (int) $request->query('limit', 10)));
        $beforeId = (int) $request->query('before_id', 0);

        $topComments = PostComment::with('user')
            ->where('post_id', $post->id)
            ->whereNull('parent_id')
            ->visible()
            ->when($beforeId > 0, function ($query) use ($beforeId) {
                $query->where('id', '<', $beforeId);
            })
            ->orderByDesc('id')
            ->take($limit + 1)
            ->get();

        $hasMore = $topComments->count() > $limit;
        $topComments = $topComments->take($limit);

        return response()->json([
            'comments' => $this->buildCommentTree($topComments),
            'comments_count' => (int) $post->comments_count,
            'has_more' => $hasMore,
            'next_cursor' => $hasMore ? (int) $topComments->last()->id : null,
        ]);
    }

    // Latest comment counts for the posts on screen (polled by the feed)
    public function counts(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|max:100',
            'ids.*' => 'integer',
        ]);

        $counts = Post::whereIn('id', $data['ids'])
            ->whereHas('user', function ($query) {
                $query->where('is_banned', false);
            })
            ->where(function ($query) {
                $query->where('privacy', 'public')
                    ->orWhere('user_id', auth()->id());
            })
            ->pluck('comments_count', 'id')
            ->map(function ($count) {
                return (int) $count;
            });

        return response()->json(['counts' => $counts]);
    }

    public function store(Request $request, $postId)
    {
        $data = $request->validate([
            'content' => 'required|string|max:500',
            'parent_id' => 'nullable|integer',
        ]);

        $post = $this->visiblePost($postId);

        if (! empty($data['parent_id'])) {
            PostComment::where('post_id', $post->id)
                ->visible()
                ->whereKey($data['parent_id'])
                ->firstOrFail();
        }

        $comment = DB::transaction(function () use ($post, $data) {
            $lockedPost = Post::whereKey($post->id)->lockForUpdate()->firstOrFail();

            if (isset($data['parent_id'])) {
                PostComment::where('post_id', $lockedPost->id)
                    ->whereNull('deleted_at')
                    ->whereKey($data['parent_id'])
                    ->firstOrFail();
            }

            $comment = PostComment::create([
                'post_id' => $lockedPost->id,
                'user_id' => auth()->id(),
                'parent_id' => $data['parent_id'] ?? null,
                'content' => trim($data['content']),
            ]);

            $lockedPost->comments_count = (int) $lockedPost->comments_count + 1;
            $lockedPost->save();

            return $comment;
        });

        return response()->json([
            'message' => 'Comment added.',
            'comments_count' => (int) $post->fresh()->comments_count,
            'comment_id' => $comment->id,
        ], 201);
    }

    public function replies(Request $request, $commentId)
    {
        $offset = max(0, (int) $request->query('offset', 0));
        $comment = $this->findComment($commentId);
        $this->visiblePost($comment->post_id);

        $comment->load('user');
        $tree = $this->buildCommentTree(collect([$comment]), $offset);

        return response()->json([
            'comments' => $tree[0]['replies'],
            'replies_count' => $tree[0]['replies_count'],
        ]);
    }

    public function update(Request $request, $commentId)
    {
        $data = $request->validate([
            'content' => 'required|string|max:500',
        ]);

        $comment = $this->findComment($commentId);
        $this->visiblePost($comment->post_id);
        abort_unless((int) $comment->user_id === (int) auth()->id(), 403);

        $newContent = trim($data['content']);
        if ($newContent !== $comment->content) {
            $comment->content = $newContent;
            $comment->edited_at = now();
            $comment->save();
        }

        return response()->json(['message' => 'Comment updated.']);
    }

    public function destroy($commentId)
    {
        $comment = $this->findComment($commentId);
        $post = $this->visiblePost($comment->post_id);
        // comment author or the post owner can delete
        abort_unless(
            (int) $comment->user_id === (int) auth()->id() || (int) $post->user_id === (int) auth()->id(),
            403
        );

        $deletedCount = DB::transaction(function () use ($comment, $post) {
            $lockedPost = Post::whereKey($post->id)->lockForUpdate()->firstOrFail();
            $comments = PostComment::where('post_id', $lockedPost->id)
                ->get(['id', 'parent_id', 'deleted_at']);
            // group once by parent, so a long reply chain stays fast
            $childIds = [];
            $activeIds = [];
            foreach ($comments as $item) {
                if ($item->parent_id !== null) {
                    $childIds[(int) $item->parent_id][] = (int) $item->id;
                }
                if ($item->deleted_at === null) {
                    $activeIds[(int) $item->id] = true;
                }
            }

            $ids = [];
            $activeDeletedCount = 0;
            $stack = [(int) $comment->id];
            while ($stack) {
                $id = array_pop($stack);
                $ids[] = $id;
                if (isset($activeIds[$id])) {
                    $activeDeletedCount++;
                }
                foreach ($childIds[$id] ?? [] as $childId) {
                    $stack[] = $childId;
                }
            }

            // in batches: MySQL allows a limited number of ids in one query
            $batches = array_chunk($ids, 1000);
            foreach ($batches as $batch) {
                DB::table('comment_reactions')->whereIn('comment_id', $batch)->delete();
                // unlink all first: InnoDB cannot cascade through more than 15 reply levels
                PostComment::whereIn('id', $batch)->update(['parent_id' => null]);
            }
            foreach ($batches as $batch) {
                PostComment::whereIn('id', $batch)->delete();
            }

            $lockedPost->comments_count = max(
                0,
                (int) $lockedPost->comments_count - $activeDeletedCount
            );
            $lockedPost->save();

            return count($ids);
        });

        return response()->json([
            'message' => 'Comment deleted.',
            'comments_count' => max(0, (int) $post->fresh()->comments_count),
            'deleted_count' => $deletedCount,
        ]);
    }

    public function react(Request $request, $commentId)
    {
        $data = $request->validate([
            'reaction' => 'required|in:like,love,haha,wow,sad,angry,remove',
        ]);

        $comment = $this->findComment($commentId);
        $this->visiblePost($comment->post_id);

        DB::transaction(function () use ($comment, $data) {
            $existing = CommentReaction::where('comment_id', $comment->id)
                ->where('user_id', auth()->id())
                ->lockForUpdate()
                ->first();

            if ($data['reaction'] === 'remove') {
                if ($existing) {
                    $existing->delete();
                }

                return;
            }

            if ($existing) {
                $existing->reaction_type = $data['reaction'];
                $existing->save();

                return;
            }

            CommentReaction::create([
                'comment_id' => $comment->id,
                'user_id' => auth()->id(),
                'reaction_type' => $data['reaction'],
            ]);
        });

        $counts = DB::table('comment_reactions')
            ->where('comment_id', $comment->id)
            ->selectRaw('reaction_type, COUNT(*) as total')
            ->groupBy('reaction_type')
            ->pluck('total', 'reaction_type')
            ->map(function ($count) {
                return (int) $count;
            })
            ->all();

        return response()->json([
            'reaction_counts' => $counts,
            'user_reaction' => $data['reaction'] === 'remove' ? null : $data['reaction'],
        ]);
    }

    public function reactions($commentId)
    {
        $comment = $this->findComment($commentId);
        $this->visiblePost($comment->post_id);
        $userId = (int) auth()->id();

        $reactions = CommentReaction::with('user')
            ->where('comment_id', $comment->id)
            ->whereHas('user', function ($query) {
                $query->whereNull('deleted_at')
                    ->where('is_banned', false);
            })
            ->orderByDesc('id')
            ->get();

        $followingLookup = Follower::where('follower_id', $userId)
            ->pluck('following_id')
            ->flip()
            ->all();

        $counts = [];
        $users = [];
        foreach ($reactions as $reaction) {
            if (!$reaction->user) { continue; }

            $type = $reaction->reaction_type ?: 'like';
            $counts[$type] = ($counts[$type] ?? 0) + 1;
            $reactorId = (int) $reaction->user->id;
            $users[] = [
                'id' => $reactorId,
                'name' => $reaction->user->name,
                'username' => $reaction->user->username,
                'avatar' => $reaction->user->avatar_url ?? asset('frontend/images/default-avatar.svg'),
                'reaction' => $type,
                'is_self' => $reactorId === $userId,
                'is_following' => isset($followingLookup[$reactorId]),
            ];
        }

        arsort($counts);

        return response()->json([
            'status' => 200,
            'total' => count($users),
            'counts' => $counts,
            'users' => $users,
        ]);
    }

    private function visiblePost($postId)
    {
        // posts of banned or deleted users are hidden, same as in the feed
        $post = Post::whereHas('user', function ($query) {
            $query->where('is_banned', false);
        })->findOrFail($postId);
        abort_unless(
            $post->privacy === 'public' || (int) $post->user_id === (int) auth()->id(),
            403
        );

        return $post;
    }

    private function findComment($commentId)
    {
        return PostComment::visible()->findOrFail($commentId);
    }

    // Each given comment gets one flat "replies" list with a page of its descendants, depth-first,
    // and "replies_count" with the total
    private function buildCommentTree($topComments, $replyOffset = 0)
    {
        if ($topComments->isEmpty()) {
            return [];
        }

        $postId = $topComments->first()->post_id;

        // visible replies of the post, grouped by parent
        $childIds = [];
        $parentIds = PostComment::where('post_id', $postId)
            ->whereNotNull('parent_id')
            ->visible()
            ->orderBy('id')
            ->pluck('parent_id', 'id');
        foreach ($parentIds as $id => $parentId) {
            $childIds[(int) $parentId][] = (int) $id;
        }

        // walk each thread with a stack; reversed so the lowest id is taken first
        $replyIds = [];
        $replyTotals = [];
        foreach ($topComments as $topComment) {
            $threadIds = [];
            $stack = array_reverse($childIds[(int) $topComment->id] ?? []);
            while ($stack) {
                $id = array_pop($stack);
                $threadIds[] = $id;
                foreach (array_reverse($childIds[$id] ?? []) as $childId) {
                    $stack[] = $childId;
                }
            }
            $replyTotals[(int) $topComment->id] = count($threadIds);
            $replyIds[(int) $topComment->id] = array_slice($threadIds, $replyOffset, self::REPLIES_PER_PAGE);
        }

        $replies = PostComment::with('user')
            ->whereIn('id', array_merge(...array_values($replyIds)))
            ->get()
            ->keyBy('id');
        $comments = $topComments->concat($replies);

        $ids = $comments->pluck('id');
        $reactionCounts = DB::table('comment_reactions')
            ->whereIn('comment_id', $ids)
            ->selectRaw('comment_id, reaction_type, COUNT(*) as total')
            ->groupBy('comment_id', 'reaction_type')
            ->get()
            ->groupBy('comment_id');

        $myReactions = DB::table('comment_reactions')
            ->whereIn('comment_id', $ids)
            ->where('user_id', auth()->id())
            ->pluck('reaction_type', 'comment_id');

        // all comments in the tree belong to the same post
        $isPostOwner = (int) Post::whereKey($postId)->value('user_id') === (int) auth()->id();

        $formatComment = function ($comment, $replies) use ($reactionCounts, $myReactions, $isPostOwner) {
            $counts = [];
            foreach ($reactionCounts->get($comment->id, collect()) as $reaction) {
                $counts[$reaction->reaction_type] = (int) $reaction->total;
            }

            return [
                'id' => (int) $comment->id,
                'parent_id' => $comment->parent_id,
                'content' => $comment->content,
                'author' => $comment->user->name,
                'avatar' => $comment->user->avatar_url,
                'time' => $comment->created_at
                    ? ($comment->created_at->diffInSeconds(now()) < 60 ? 'few seconds ago' : $comment->created_at->diffForHumans())
                    : '',
                'time_iso' => $comment->created_at ? $comment->created_at->toIso8601String() : null,
                'is_edited' => $comment->edited_at !== null,
                'is_owner' => (int) $comment->user_id === (int) auth()->id(),
                'can_delete' => $isPostOwner || (int) $comment->user_id === (int) auth()->id(),
                'reaction_counts' => $counts,
                'user_reaction' => $myReactions->get($comment->id),
                'replies' => $replies,
            ];
        };

        $items = [];
        foreach ($topComments as $topComment) {
            $threadReplies = [];
            foreach ($replyIds[(int) $topComment->id] as $id) {
                // skip a reply deleted between the two queries
                if ($replies->has($id)) {
                    $threadReplies[] = $formatComment($replies->get($id), []);
                }
            }
            $item = $formatComment($topComment, $threadReplies);
            $item['replies_count'] = $replyTotals[(int) $topComment->id];
            $items[] = $item;
        }

        return $items;
    }
}
