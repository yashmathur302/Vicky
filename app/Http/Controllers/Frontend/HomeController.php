<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Follower;
use App\Models\Post;
use App\Models\PostLike;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    private const PAGE_SIZE = 5;

    public function index()
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        // "People you may know"
        // (functionality phase): accepted friends aur blocked users will be removed
        $userId = $user->getAuthIdentifier();

        $suggestions = User::with('userInfo')
            ->where('user_role', 'user')
            ->where('is_banned', false)
            ->whereKeyNot($userId)
            ->whereNotIn('id', Follower::where('follower_id', $userId)->select('following_id'))
            ->latest('id')
            ->limit(5)
            ->get(['id', 'name', 'username']);

        $feelings = [
            'happy'      => '😊 Happy',
            'sad'        => '😢 Sad',
            'laughing'   => '😂 Laughing',
            'loved'      => '😍 Loved',
            'excited'    => '🥳 Excited',
            'thoughtful' => '🤔 Thoughtful',
            'motivated'  => '😤 Motivated',
        ];

        return view('frontend.home', compact('user', 'suggestions', 'feelings'));
    }

    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cursor' => ['nullable', 'integer', 'min:0'],
        ]);

        $offset = (int) ($data['cursor'] ?? 0);

        $userId = Auth::id();
        $friendIds = []; 

        // $postsQuery = Post::with(['user', 'media'])
        $postsQuery = Post::with(['user.userInfo', 'media'])
            ->whereHas('user', function ($q) {
                    $q->whereNull('deleted_at')->where('is_banned', false);
                })
            ->where(function($query) use ($userId, $friendIds) {
                $query->where('privacy', 'public')
                      ->orWhere('user_id', $userId)
                      ->orWhere(function($q) use ($friendIds) {
                          $q->where('privacy', 'friends')
                            ->whereIn('user_id', $friendIds);
                      });
            })
            ->latest('id')
            ->skip($offset)
            ->take(self::PAGE_SIZE)
            ->get();

        $postIds = $postsQuery->pluck('id');

        // 1. Current user ke reactions ek hi query me fetch karein
        $userReactions = PostLike::whereIn('post_id', $postIds)
            ->where('user_id', $userId)
            ->pluck('likes_type', 'post_id');

        // 2. Har post ke active reactions ka breakdown ek hi query me fetch karein
        $reactionStats = PostLike::whereIn('post_id', $postIds)
            ->whereHas('user', function ($q) {
                $q->whereNull('deleted_at')->where('is_banned', false);
            })
            ->select('post_id', 'likes_type', DB::raw('count(*) as total'))
            ->groupBy('post_id', 'likes_type')
            ->orderByDesc('total')
            ->get()
            ->groupBy('post_id');

        $html = '';
        foreach ($postsQuery as $post) {
            $formattedMedia = [];
            $formattedDoc = null;

            foreach ($post->media as $media) {
                $fullUrl = asset('storage/posts/media/' . $media->media_url);

                if ($media->media_type === 'document') {
                    $formattedDoc = [
                        'name' => basename($media->media_url), 
                        'ext'  => pathinfo($media->media_url, PATHINFO_EXTENSION),
                        'size' => 'Document', 
                        'url'  => $fullUrl
                    ];
                } else {
                    $formattedMedia[] = [
                        'type' => $media->media_type,
                        'url'  => $fullUrl
                    ];
                }
            }

            $postReactionGroup = $reactionStats->get($post->id, collect());
            $countsMap = $postReactionGroup->pluck('total', 'likes_type')->map(fn($v) => (int) $v)->toArray();
            $totalLikes = array_sum($countsMap);
            $topReactions = array_slice(array_keys($countsMap), 0, 3);
            $myReaction = $userReactions->get($post->id);

            $formattedPost = [
                'id'              => $post->id,
                'author_id'       => $post->user_id,
                'author'          => $post->user?->name ?? 'Unknown User',
                'avatar'          => $post->user?->avatar_url ?: asset('frontend/images/default-avatar.svg'),
                // 'author'          => $post->user->name,
                // 'avatar'          => asset('frontend/images/default-avatar.svg'),
                'time'            => $post->created_at->diffForHumans(),
                'is_edited'       => ($post->created_at && $post->updated_at) 
                                        ? $post->updated_at->gt($post->created_at) 
                                        : false,
                'audience'        => $post->privacy ?? 'public',
                'text'            => $post->caption,
                'feeling'         => $post->feeling ? 'feeling ' . ucfirst($post->feeling) : null,
                'location'        => $post->location_name,
                'media'           => $formattedMedia,
                'document'        => $formattedDoc,
                'likes'           => $totalLikes,
                'liked'           => !empty($myReaction),
                'user_reaction'   => $myReaction,
                'top_reactions'   => $topReactions,
                'reaction_counts' => $countsMap,
                'comments_count'  => $post->comments_count ?? 0,
                'shares'          => $post->share_count ?? 0,
                'comments'        => [],
            ];

            $html .= view('frontend.partials.post-card', ['post' => $formattedPost])->render();
        }

        $next = $postsQuery->count() === self::PAGE_SIZE ? $offset + self::PAGE_SIZE : null;

        return response()->json([
            'html'        => $html,
            'next_cursor' => $next,
        ]);
    }

    // TEMP SAMPLE DATA (design phase)
    private function samplePosts(): array
    {
        $avatar      = asset('frontend/images/default-avatar.svg');
        $placeholder = asset('frontend/images/placeholder-media.svg');

        $people = ['Chris', 'Robert', 'Martin', 'Bruce', 'Tom', 'Kat', 'Ryan', 'Alen'];
        $times  = ['Just now', '12 min ago', '1 hour ago', '3 hours ago', '6 hours ago', 'Yesterday', '2 days ago'];

        $templates = [
            [
                'text'     => "Uploaded the revision notes for Organic Chemistry.\nPlease go through the reaction mechanisms before Friday's test. Ask here if anything is unclear, and we will go through it together in the study group tonight. Also check the practice sheet, because the last three questions look very much like the exam pattern.",
                'media'    => 0, 'doc' => ['name' => 'Organic-Chemistry-Notes.pdf', 'ext' => 'pdf', 'size' => '2.4 MB'],
                'feeling'  => null, 'location' => null, 'audience' => 'public',
            ],
            [
                'text'     => 'Lab day at the science block. Our team finally got the titration right!',
                'media'    => 4, 'doc' => null,
                'feeling'  => 'ðŸ¥³ Celebratory', 'location' => 'Science Block, Main Campus', 'audience' => 'public',
            ],
            [
                'text'     => 'Does anyone have a simple way to remember the trigonometric identities?',
                'media'    => 0, 'doc' => null,
                'feeling'  => 'ðŸ¤” Thoughtful', 'location' => null, 'audience' => 'friends',
            ],
            [
                'text'     => 'Hackathon prep has started. Sharing the problem statements and the schedule.',
                'media'    => 2, 'doc' => ['name' => 'Hackathon-Schedule.xlsx', 'ext' => 'xlsx', 'size' => '180 KB'],
                'feeling'  => 'ðŸ˜¤ Motivated', 'location' => null, 'audience' => 'public',
            ],
            [
                'text'     => 'Library session photos from this morning.',
                'media'    => 1, 'doc' => null,
                'feeling'  => null, 'location' => 'Central Library', 'audience' => 'public',
            ],
            [
                'text'     => 'Notes from today\'s webinar on career paths in data science.',
                'media'    => 6, 'doc' => null,
                'feeling'  => 'ðŸ˜Š Happy', 'location' => null, 'audience' => 'private',
            ],
        ];

        $posts = [];
        for ($i = 0; $i < 24; $i++) {
            $t       = $templates[$i % count($templates)];
            $author  = $people[$i % count($people)];
            $media   = [];
            for ($m = 0; $m < $t['media']; $m++) {
                $media[] = ['type' => 'image', 'url' => $placeholder];
            }

            $comments = [];
            if ($i % 3 !== 0) {
                $comments[] = ['author' => $people[($i + 2) % count($people)], 'avatar' => $avatar, 'text' => 'This is really helpful, thank you!', 'time' => '1 hour ago'];
            }
            if ($i % 4 === 1) {
                $comments[] = ['author' => $people[($i + 5) % count($people)], 'avatar' => $avatar, 'text' => 'Can you share more details about this?', 'time' => '30 min ago'];
            }

            $posts[] = [
                'id'             => $i + 1,
                'author'         => $author,
                'avatar'         => $avatar,
                'time'           => $times[$i % count($times)],
                'audience'       => $t['audience'],
                'text'           => $t['text'],
                'feeling'        => $t['feeling'],
                'location'       => $t['location'],
                'media'          => $media,
                'document'       => $t['doc'],
                'likes'          => ($i * 7) % 90 + 3,
                'liked'          => $i % 5 === 0,
                'comments_count' => count($comments),
                'shares'         => $i % 4,
                'comments'       => $comments,
            ];
        }

        return $posts;
    }
}