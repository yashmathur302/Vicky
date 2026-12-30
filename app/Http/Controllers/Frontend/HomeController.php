<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Post;
use App\Models\Follower;
use App\Support\PostFormatter;
use App\Models\PostLike;

class HomeController extends Controller
{
public function index()
{
    $user = auth()->user();

    if (!$user) {
        return redirect()->route('login');
    }

    // suggestions for people you may know
    $alreadyFollowing = Follower::where('follower_id', $user->id)
    ->select('following_id');

    $suggestions = User::with('userInfo')  
    
        ->where('user_role', 'user')
        ->where('is_banned', false)
        ->where('id', '!=', $user->id)
        ->whereNotIn('id', $alreadyFollowing)
         ->orderBy('id', 'desc')
        ->limit(5)              
        ->get(['id', 'name', 'username']);

    $feelings = [
        'happy' => '😊 Happy',
        'sad'=> '😢 Sad',
        'laughing' =>  '😂 Laughing',
        'loved'=> '😍 Loved',
        'excited' => '🥳 Excited',
        'thoughtful'=> '🤔 Thoughtful',
        'motivated'=> '😤 Motivated',
    ];

    // online users dummy data
    $onlineNow = ['Chris','Robert', 'Martin','Bruce','Tom', 'Kat'];

    return view('frontend.home', compact('user','suggestions','feelings', 'onlineNow'));
}

public function feed(Request $request)
{
    $request->validate([
        'cursor'=> 'nullable|integer|min:0',
        'user_id'=> 'nullable|integer',
    ]);

    $offset = (int) $request->get('cursor', 0);
    $userId  =  auth()->id(); 
    $perPage = 5;

    $posts = Post::with(['user.userInfo', 'media'])
        ->whereHas('user', function ($q) {
            $q->whereNull('deleted_at')->where('is_banned', false);
            
        })
        ->where(function ($q) use ($userId) {
            $q->where('privacy', 'public')
                ->orWhere('user_id', $userId);
        })

        // Media popup: only this user's photo/video posts
        ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id)
        ->whereHas('media', fn ($m) => $m->where('media_type', '!=', 'document')))
        ->orderBy('id', 'desc')
        ->skip($offset)
        ->take($perPage)
        ->get();

    if ($posts->isEmpty()) {
        return response()->json([ 'html' => '','next_cursor' => null, ]);
    }

    $postIds = $posts->pluck('id');

    $myReactions = PostLike::whereIn('post_id', $postIds)
        ->where('user_id', $userId)
        ->pluck('likes_type', 'post_id');

    $allReactions = PostLike::whereIn('post_id', $postIds)
        ->whereHas('user', function ($q) {
            $q->whereNull('deleted_at')->where('is_banned', false);
        })
        ->selectRaw('post_id, likes_type, count(*) as total')
        ->groupBy('post_id', 'likes_type')
        ->orderByDesc('total')
        ->get()
        ->groupBy('post_id');

    $html = '';

    foreach ($posts as $post) {
        $formattedPost = PostFormatter::forFeed(
            $post,
            $userId,
            $myReactions->get($post->id),
            $allReactions->get($post->id, collect())
        );

        $html .= view('frontend.partials.post-card', ['post' => $formattedPost])->render();
    }

    $nextCursor = $posts->count() === $perPage ? $offset + $perPage : null;
    return response()->json([
        'html' => $html,
        'next_cursor' => $nextCursor,
    ]);
}
}