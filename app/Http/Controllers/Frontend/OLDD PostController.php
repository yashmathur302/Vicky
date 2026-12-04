<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\PostMedia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Support\SmartLog;
use App\Models\PostLike;
use App\Models\Follower;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class PostController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validate Payload (Max 6 files overall)
        $validator = Validator::make($request->all(), [
            'content'  => 'nullable|string|max:5000|required_without:media',
            'media'    => 'nullable|array|max:6|required_without:content',
            'media.*'  => 'file|mimes:jpeg,jpg,png,webp,gif,mp4,webm,pdf|max:51200',
            'privacy'  => 'required|in:public,friends,private',
            'feeling'  => 'nullable|string|max:50',
            'location' => 'nullable|string|max:120',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $mediaFiles = $request->file('media') ?? [];
        $counts = ['image' => 0, 'video' => 0, 'document' => 0];

        foreach ($mediaFiles as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $sizeMB = $file->getSize() / 1048576;

            if (in_array($ext, ['mp4', 'webm'], true)) {
                $counts['video']++;
                if ($sizeMB > 50) {
                    return response()->json(['message' => 'Video size cannot exceed 50 MB.'], 422);
                }
            } elseif ($ext === 'pdf') {
                $counts['document']++;
                if ($sizeMB > 10) {
                    return response()->json(['message' => 'PDF document size cannot exceed 10 MB.'], 422);
                }
            } else {
                $counts['image']++;
                if ($sizeMB > 5) {
                    return response()->json(['message' => 'Each image must be under 5 MB.'], 422);
                }
            }
        }

        // Strict Mutual Exclusivity Check (Cannot mix Image, Video, or PDF)
        $activeCategories = array_filter($counts);
        if (count($activeCategories) > 1) {
            return response()->json(['message' => 'You cannot mix photos, videos, and PDF documents in a single post.'], 422);
        }
        if ($counts['image'] > 6) {
            return response()->json(['message' => 'You can upload a maximum of 6 images per post.'], 422);
        }
        if ($counts['video'] > 1) {
            return response()->json(['message' => 'Only 1 video is allowed per post.'], 422);
        }
        if ($counts['document'] > 1) {
            return response()->json(['message' => 'Only 1 PDF document is allowed per post.'], 422);
        }

        try {
            $user = Auth::user();
            $postType = !empty($activeCategories) ? array_key_first($activeCategories) : 'text';

            // Create the Post
            $post = Post::create([
                'user_id'       => $user->id,
                'post_type'     => $postType,
                'caption'       => $request->input('content'),
                'privacy'       => $request->input('privacy'),
                'feeling'       => $request->input('feeling'),
                'location_name' => $request->input('location'),
            ]);

            // Handle Media Uploads
            $formattedMedia = [];
            $formattedDoc = null;

            foreach ($mediaFiles as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                
                $sizeMB = $file->getSize() / 1048576;
                if (in_array($ext, ['jpeg', 'png', 'webp', 'gif']) && $sizeMB > 5) continue;
                if (in_array($ext, ['pdf']) && $sizeMB > 10) continue;

                if (in_array($ext, ['mp4', 'webm'])) $mediaType = 'video';
                elseif (in_array($ext, ['pdf'])) $mediaType = 'document';
                else $mediaType = 'image';

                $filename = $file->hashName();
                $file->storeAs('posts/media', $filename, 'public');

                PostMedia::create([
                    'post_id'    => $post->id,
                    'media_url'  => $filename,
                    'media_type' => $mediaType,
                ]);

                $fullUrl = asset('storage/posts/media/' . $filename);

                if ($mediaType === 'document') {
                    $formattedDoc = [
                        'name' => $file->getClientOriginalName(),
                        'ext'  => $ext,
                        'size' => round($sizeMB, 1) . ' MB',
                        'url'  => $fullUrl
                    ];
                } else {
                    $formattedMedia[] = ['type' => $mediaType, 'url' => $fullUrl];
                }
            }
            
            $formattedPost = [
                'id'             => $post->id,
                'author_id'      => $user->id,
                'author'         => $user->name,
                'avatar'         => $user->avatar_url ?: asset('frontend/images/default-avatar.svg'),
                // 'avatar'         => asset('frontend/images/default-avatar.svg'),
                'time'           => 'Just now',
                'audience'       => $post->privacy,
                'text'           => $post->caption,
                'feeling'        => $post->feeling ? 'feeling ' . ucfirst($post->feeling) : null,
                'location'       => $post->location_name,
                'media'          => $formattedMedia,
                'document'       => $formattedDoc,
                'likes'          => 0,
                'liked'          => false,
                'user_reaction'   => null,
                'top_reactions'   => [],
                'reaction_counts' => [],
                'comments_count' => 0,
                'shares'         => 0,
                'comments'       => [],
            ];

            // Render single post HTML
            $html = view('frontend.partials.post-card', ['post' => $formattedPost])->render();

            return response()->json([
                'message' => 'Post created successfully!',
                'html'    => $html
            ]);

        } catch (\Exception $e) {
            SmartLog::throttledError('Post Creation Error: ' . $e->getMessage());
            return response()->json(['message' => 'Something went wrong while posting.'], 500);
        }
    }
    
    public function destroy($id)
    {
        try {
            $post = Post::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            DB::transaction(fn () => $post->delete());

            return response()->json([
                'status'  => 200,
                'message' => 'Post deleted successfully.',
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Post not found or already deleted.',
            ], 404);
        } catch (\Throwable $e) {
            SmartLog::throttledError('Post Delete Error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Unable to delete post right now.',
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'content' => 'nullable|string|max:5000',
            'privacy' => 'sometimes|required|in:public,friends,private',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            // Security: Ensure only the owner can edit
            // $post = Post::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

            // if ($request->has('content')) {
            //     $post->caption = $request->input('content');
            // }
            // if ($request->filled('privacy')) {
            //     $post->privacy = $request->input('privacy');
            // }
            // $post->save();
            
            // Security: Ensure only the owner can edit
            $post = Post::where('id', $id)->where('user_id', Auth::id())->firstOrFail();

            if ($request->has('content')) {
                $newContent = trim((string) $request->input('content', ''));

                // Text-only post (bina photo/video/PDF ke) ko blank save hone se roko
                if ($newContent === '' && !$post->media()->exists()) {
                    return response()->json([
                        'message' => 'A text-only post cannot be empty. Please write something or delete the post.'
                    ], 422);
                }

                $post->caption = $newContent !== '' ? $newContent : null;
            }
            if ($request->filled('privacy')) {
                $post->privacy = $request->input('privacy');
            }
            $post->save();

            // Map privacy to icons for immediate frontend sync
            $iconMap = [
                'public' => 'fa-earth-asia',
                'friends' => 'fa-user-group',
                'private' => 'fa-lock'
            ];

            // text ko pehle XSS safe banayein
            $rawText = $post->caption ?? '';
            $escapedText = e($rawText);
            
            // Smart Regex: 'http://', 'www.', aur 'domain.com' teeno pakad lega
            $linkedText = preg_replace_callback('/(https?:\/\/[^\s]+|(?:www\.)?[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}[^\s]*)/i', function($matches) {
                $url = $matches[1];
                // Agar user ne http:// nahi lagaya, toh JS / Laravel error na de, hum automatically prefix kar denge
                $href = (strpos($url, 'http') !== 0) ? 'https://' . $url : $url;
                return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none">' . $url . '</a>';
            }, $escapedText);

            return response()->json([
                'status'  => 200,
                'message' => 'Post updated successfully.',
                'raw'     => $rawText, // Ye JS textarea me wapas raw text dalega
                'html'    => nl2br($linkedText), // Ye screen par clickable link dikhayega
                'privacy' => $post->privacy,
                'icon'    => $iconMap[$post->privacy] ?? 'fa-earth-asia'
            ]);

        } catch (\Exception $e) {
            SmartLog::throttledError('Post Update Error: ' . $e->getMessage());
            return response()->json(['message' => 'Unable to update post right now.'], 500);
        }
    }
    
    public function toggleLike(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'post_id'  => 'required|integer|exists:posts,id',
            'reaction' => 'nullable|string|in:like,love,haha,wow,sad,angry,remove',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            $userId = Auth::id();
            $postId = (int) $request->input('post_id');
            $reaction = $request->input('reaction');

            $result = DB::transaction(function () use ($postId, $userId, $reaction) {
                $post = Post::where('id', $postId)->lockForUpdate()->firstOrFail();

                $existing = PostLike::where('post_id', $post->id)
                    ->where('user_id', $userId)
                    ->first();

                $currentReaction = null;

                if ($reaction === 'remove' || empty($reaction)) {
                    if ($existing) {
                        $existing->delete();
                    }
                } else {
                    if ($existing) {
                        $existing->likes_type = $reaction;
                        $existing->save();
                    } else {
                        PostLike::create([
                            'user_id'    => $userId,
                            'post_id'    => $post->id,
                            'likes_type' => $reaction,
                        ]);
                    }
                    $currentReaction = $reaction;
                }

                // Active users ke reactions ka real-time breakdown aur self-healing count
                $countsMap = PostLike::where('post_id', $post->id)
                    ->whereHas('user', function ($q) {
                        $q->whereNull('deleted_at')->where('is_banned', false);
                    })
                    ->select('likes_type', DB::raw('count(*) as total'))
                    ->groupBy('likes_type')
                    ->orderByDesc('total')
                    ->pluck('total', 'likes_type')
                    ->map(fn($v) => (int) $v)
                    ->toArray();

                $totalLikes = array_sum($countsMap);
                $topReactions = array_slice(array_keys($countsMap), 0, 3);

                Post::where('id', $post->id)->update(['likes_count' => $totalLikes]);

                return [
                    'user_reaction'   => $currentReaction,
                    'likes_count'     => $totalLikes,
                    'top_reactions'   => $topReactions,
                    'reaction_counts' => $countsMap,
                ];
            });

            return response()->json(array_merge(['status' => 200], $result));

        } catch (\Throwable $e) {
            SmartLog::throttledError('Post Reaction Error: ' . $e->getMessage());
            return response()->json(['message' => 'Could not update reaction.'], 500);
        }
    }

    public function getLikesData($id)
    {
        try {
            $userId = Auth::id();
            $post = Post::findOrFail($id);

            // only owner can see the private post like/reactipns
            if ($post->privacy === 'private' && (int) $post->user_id !== (int) $userId) {
                return response()->json(['message' => 'Unauthorized access.'], 403);
            }
            
            // $likes = PostLike::with('user')
            $likes = PostLike::with('user.userInfo')
                ->where('post_id', $post->id)
                ->whereHas('user', function ($q) {
                    $q->whereNull('deleted_at')
                      ->where('is_banned', false)
                      ->where('account_status', 'active');
                })
                ->latest('id')
                ->get();

            // $likes = PostLike::with(['user' => function ($q) {
            //         $q->select('id', 'name', 'username', 'profile_picture', 'deleted_at', 'is_banned');
            //     }])
            //     ->where('post_id', $post->id)
            //     ->whereHas('user', function ($q) {
            //         $q->whereNull('deleted_at')->where('is_banned', false);
            //     })
            //     ->latest('id')
            //     ->get();

            $followingIds = Follower::where('follower_id', $userId)
                ->pluck('following_id')
                ->map(fn($v) => (int) $v)
                ->toArray();

            $countsMap = [];
            $usersList = [];

            foreach ($likes as $like) {
                if (!$like->user) continue;

                $type = $like->likes_type ?: 'like';
                $countsMap[$type] = ($countsMap[$type] ?? 0) + 1;

                $likerId = (int) $like->user->id;
                $usersList[] = [
                    'id'           => $likerId,
                    'name'         => $like->user->name,
                    'username'     => $like->user->username,
                    'avatar'       => $like->user->avatar_url ?? asset('frontend/images/default-avatar.svg'),
                    'reaction'     => $type,
                    'is_self'      => $likerId === (int) $userId,
                    'is_following' => in_array($likerId, $followingIds, true),
                ];
            }

            arsort($countsMap);

            return response()->json([
                'status' => 200,
                'total'  => count($usersList),
                'counts' => $countsMap,
                'users'  => $usersList,
            ]);

        } catch (\Throwable $e) {
            SmartLog::throttledError('Fetch Likes List Error: ' . $e->getMessage());
            return response()->json(['message' => 'Unable to load reactions list.'], 500);
        }
    }
}