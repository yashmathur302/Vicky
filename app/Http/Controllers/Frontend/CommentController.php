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
    public function index($postId)
    {
        $post = $this->visiblePost($postId);

        return response()->json([
            'comments' => $this->getComments($post->id),
            'comments_count' => (int) $post->comments_count,
        ]);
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

        $tree = $this->getComments($comment->post_id);
        $findComment = function ($items) use (&$findComment, $commentId) {
            foreach ($items as $item) {
                if ((int) $item['id'] === (int) $commentId) {
                    return $item;
                }

                $found = $findComment($item['replies']);
                if ($found) {
                    return $found;
                }
            }

            return null;
        };

        $parent = $findComment($tree);

        return response()->json(['comments' => $parent['replies'] ?? []]);
    }

    public function update(Request $request, $commentId)
    {
        $data = $request->validate([
            'content' => 'required|string|max:500',
        ]);

        $comment = $this->findComment($commentId);
        $this->visiblePost($comment->post_id);
        abort_unless((int) $comment->user_id === (int) auth()->id(), 403);

        $comment->content = trim($data['content']);
        $comment->save();

        return response()->json(['message' => 'Comment updated.']);
    }

    public function destroy($commentId)
    {
        $comment = $this->findComment($commentId);
        $post = $this->visiblePost($comment->post_id);
        abort_unless((int) $comment->user_id === (int) auth()->id(), 403);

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

    private function getComments($postId)
    {
        $comments = PostComment::with('user')
            ->where('post_id', $postId)
            ->whereNull('deleted_at')
            ->whereHas('user', function ($query) {
                $query->where('is_banned', false);
            })
            ->orderBy('id')
            ->get();

        if ($comments->isEmpty()) {
            return [];
        }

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

        $children = [];
        foreach ($comments as $comment) {
            $parentId = $comment->parent_id ?: 0;
            $children[$parentId][] = $comment;
        }

        $buildTree = function ($parentId) use (&$buildTree, &$children, $reactionCounts, $myReactions) {
            $items = [];
            $childComments = $children[$parentId] ?? [];
            if ($parentId === 0) {
                $childComments = array_reverse($childComments);
            }

            foreach ($childComments as $comment) {
                $counts = [];
                foreach ($reactionCounts->get($comment->id, collect()) as $reaction) {
                    $counts[$reaction->reaction_type] = (int) $reaction->total;
                }

                $items[] = [
                    'id' => (int) $comment->id,
                    'parent_id' => $comment->parent_id,
                    'content' => $comment->content,
                    'author' => $comment->user->name,
                    'avatar' => $comment->user->avatar_url,
                    'time' => $comment->created_at ? $comment->created_at->diffForHumans() : '',
                    'is_owner' => (int) $comment->user_id === (int) auth()->id(),
                    'reaction_counts' => $counts,
                    'user_reaction' => $myReactions->get($comment->id),
                    'replies' => $buildTree((int) $comment->id),
                ];
            }

            return $items;
        };

        return $buildTree(0);
    }
}
