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
    public function index(Request $request, $postId)
    {
        $post = $this->visiblePost($postId);

        // 10 top-level comments per request; "limit" is used when the page reloads what is already shown
        $limit = min(100, max(10, (int) $request->query('limit', 10)));
        $beforeId = (int) $request->query('before_id', 0);

        $topComments = PostComment::with('user')
            ->where('post_id', $post->id)
            ->whereNull('parent_id')
            ->whereNull('deleted_at')
            ->whereHas('user', function ($query) {
                $query->where('is_banned', false);
            })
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
                ->whereNull('deleted_at')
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

    public function replies($commentId)
    {
        $comment = $this->findComment($commentId);
        $this->visiblePost($comment->post_id);

        $comment->load('user');
        $tree = $this->buildCommentTree(collect([$comment]));

        return response()->json(['comments' => $tree[0]['replies'] ?? []]);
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
            $activeIds = $comments->filter(function ($item) {
                return $item->deleted_at === null;
            })->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all();
            $ids = [(int) $comment->id];
            $parents = $ids;

            while ($parents) {
                $children = $comments->whereIn('parent_id', $parents)->pluck('id')
                    ->map(function ($id) {
                        return (int) $id;
                    })
                    ->all();
                $ids = array_merge($ids, $children);
                $parents = $children;
            }

            $ids = array_values(array_unique($ids));
            $activeDeletedCount = count(array_intersect($ids, $activeIds));
            DB::table('comment_reactions')->whereIn('comment_id', $ids)->delete();
            PostComment::whereIn('id', $ids)->delete();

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
        $post = Post::findOrFail($postId);
        abort_unless(
            $post->privacy === 'public' || (int) $post->user_id === (int) auth()->id(),
            403
        );

        return $post;
    }

    private function findComment($commentId)
    {
        return PostComment::whereNull('deleted_at')->findOrFail($commentId);
    }

    // Returns the given top-level comments, each with all of its replies (any depth) in one flat list.
    // Replies are not nested in each other: a long reply chain would exceed the JSON depth limit.
    private function buildCommentTree($topComments)
    {
        if ($topComments->isEmpty()) {
            return [];
        }

        $postId = $topComments->first()->post_id;

        // reply ids of the post, grouped by the comment they answer
        $childIds = [];
        $replyRows = PostComment::where('post_id', $postId)
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->whereHas('user', function ($query) {
                $query->where('is_banned', false);
            })
            ->orderBy('id')
            ->toBase()
            ->get(['id', 'parent_id']);
        foreach ($replyRows as $row) {
            $childIds[(int) $row->parent_id][] = (int) $row->id;
        }

        // each reply is followed by its own replies; a stack is used so depth is not limited
        $threadIds = [];
        foreach ($topComments as $topComment) {
            $topId = (int) $topComment->id;
            $threadIds[$topId] = [];
            $stack = array_reverse($childIds[$topId] ?? []);

            while ($stack) {
                $replyId = array_pop($stack);
                $threadIds[$topId][] = $replyId;
                foreach (array_reverse($childIds[$replyId] ?? []) as $childId) {
                    $stack[] = $childId;
                }
            }
        }

        $replyIds = array_merge(...array_values($threadIds));
        $replies = PostComment::with('user')
            ->whereIntegerInRaw('id', $replyIds)
            ->get()
            ->keyBy('id');

        $ids = array_merge(array_keys($threadIds), $replyIds);
        $reactionCounts = DB::table('comment_reactions')
            ->whereIntegerInRaw('comment_id', $ids)
            ->selectRaw('comment_id, reaction_type, COUNT(*) as total')
            ->groupBy('comment_id', 'reaction_type')
            ->get()
            ->groupBy('comment_id');

        $myReactions = DB::table('comment_reactions')
            ->whereIntegerInRaw('comment_id', $ids)
            ->where('user_id', auth()->id())
            ->pluck('reaction_type', 'comment_id');

        // all comments in the tree belong to the same post
        $isPostOwner = (int) Post::whereKey($postId)->value('user_id') === (int) auth()->id();

        $format = function ($comment, array $commentReplies) use ($reactionCounts, $myReactions, $isPostOwner) {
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
                'replies' => $commentReplies,
            ];
        };

        $items = [];
        foreach ($topComments as $topComment) {
            $flatReplies = [];
            foreach ($threadIds[(int) $topComment->id] as $replyId) {
                // a reply can be deleted between the two queries
                if ($reply = $replies->get($replyId)) {
                    $flatReplies[] = $format($reply, []);
                }
            }
            $items[] = $format($topComment, $flatReplies);
        }

        return $items;
    }
}
