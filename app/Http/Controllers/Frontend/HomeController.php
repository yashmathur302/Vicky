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
    ]);

    $offset = (int) $request->get('cursor', 0);
    $userId  =  auth()->id(); 
    $perPage = 5;

    $posts = Post::with(['user.userInfo', 'media'])
        ->whereHas('user', function ($q) {
            $q->whereNull('deleted_at')->where('is_banned', false);
            
        })
        ->where(function ($q) use ($userId) {
            // TODO: add friends privacy filter once Friendship logic is ready
            $q->where('privacy', 'public')
                ->orWhere('user_id', $userId);
        })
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

// private function buildPostData($post,  $myReaction, $reactionRows)
// {
//      $mediaList = [];
//      $docFile = null;

//     foreach ($post->media as $item) {
//         $fileUrl = asset('storage/posts/media/' . $item->media_url);

//         if ($item->media_type === 'document') {
//             $docFile = [
//                 'name'=> basename($item->media_url),
//                 'ext' => pathinfo($item->media_url, PATHINFO_EXTENSION),          
//               'size' => 'Document',
//                 'url'=> $fileUrl,
//             ];
//         } else {
//           $mediaList[] = [
//                 'type' => $item->media_type,
//                 'url' => $fileUrl,
//             ];
//         }
//     }

//     $counts = [];
//     $totalLikes = 0;

//     if ($reactionRows) {
//         foreach ($reactionRows as $row) { $cnt = (int) $row->total;
//             $counts[$row->likes_type] = $cnt;
//             $totalLikes += $cnt;
//         }
//     }

//     $topReactions  = array_slice(array_keys($counts), 0, 3);
//     $authorName = $post->user ? $post->user->name : 'Unknown User';
//     $avatar =  ($post->user && $post->user->avatar_url) ?  $post->user->avatar_url : asset('frontend/images/default-avatar.svg');
//     $isEdited = $post->created_at && $post->updated_at && $post->updated_at->gt($post->created_at);

//     return [ 'id' => $post->id,
//         'author_id' => $post->user_id,
//          'author' => $authorName,
//         'avatar'=> $avatar,
//         'time' => $post->created_at ? $post->created_at->diffForHumans() : '',
//         'is_edited' => $isEdited, 
//         'audience' => $post->privacy ?? 'public',
//         'text' => $post->caption,
//         'feeling'=> $post->feeling ? 'feeling ' . ucfirst($post->feeling) : null,
//         'location' => $post->location_name,
//         'media' =>  $mediaList,
//         'document' => $docFile,
//          'likes' =>  $totalLikes,
//         'liked'=> !empty($myReaction),
//         'user_reaction' => $myReaction,
//         'top_reactions'=> $topReactions,
//         'reaction_counts'=> $counts,
//         'comments_count' => $post->comments_count ?? 0,
//          'shares' => $post->share_count ?? 0,
//         'comments' => [],
        
//     ];
// }
}