<?php

namespace App\Http\Controllers\Frontend;


use App\Models\Post;
use App\Http\Controllers\Controller;
use App\Models\PostMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\PostLike;  
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Models\Follower;
use App\Support\SmartLog;
use App\Support\PostFormatter;


class PostController extends Controller
{
    
    
public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        
        'content'=> 'nullable|string|max:5000|required_without:media',
        'media' =>  'nullable|array|max:6|required_without:content',
        'media.*'=>'file|mimes:jpeg,jpg,png,webp,gif,mp4,webm,pdf|max:51200',
        'privacy'=>  'required|in:public,friends,private',
        'feeling' =>  'nullable|string|max:50',
        'location'=>  'nullable|string|max:120',
        
    ]);

    if ($validator->fails())
    {return response()->json(['message' => $validator->errors()->first()], 422); }
         
    $mediaFiles = $request->file('media') ?? [];
    $counts = ['image' => 0, 'video' => 0, 'document' => 0];
    $parsedFiles = [];

    foreach ($mediaFiles as $file) {
        $ext = strtolower($file->getClientOriginalExtension());
        $sizeMB = $file->getSize() / 1048576;
        
        if (in_array($ext, ['mp4', 'webm'])) {
            if ($sizeMB > 50) {
                return response()->json(['message' => 'Video size cannot exceed 50 MB.'], 422);
            }
            
            $counts['video']++;
            $type = 'video';
        } 
    elseif ($ext === 'pdf') {
        if ($sizeMB > 10) {
            return response()->json(['message' => 'PDF document size cannot exceed 10 MB.'],  422);
        }
        $counts['document']++;
        $type = 'document';
    }else {
        if ($sizeMB > 5) {
            return response()->json(['message' =>  'Each image must be under 5 MB.'], 422);
        }
        
        $counts['image']++;   
        $type = 'image';
        
    }

    $parsedFiles[] = [
     'file' => $file,
      'ext' => $ext,
     'size_mb' => $sizeMB,
     'type' => $type,
    ];
    }

    // make sure user is not mixing different mediq types
    $usedTypes = array_keys(array_filter($counts));
    if (count($usedTypes) > 1){
        return response()->json(['message' =>'You cannot mix photos, videos, and PDF documents in a single post.'], 422);
    }  
                                 
    if ($counts['image'] > 6) {
        return response()->json(['message' => 'You can upload a maximum of 6 images per post.'], 422);
    }

    if ($counts['video'] > 1){ return response()->json(['message' => 'Only 1 video is allowed per post.'], 422);}
    if ($counts['document'] > 1)  { return response()->json(['message' => 'Only 1 PDF document is allowed per post.'], 422);  }

    try  {
        
      $user = auth()->user();
        $postType = count($usedTypes) > 0 ? $usedTypes[0] : 'text';
        
        $post = Post::create([
            'user_id' => $user->id,
            'post_type'=>$postType,
             'caption' =>$request->input('content'),
            'privacy'=>$request->input('privacy'),
            'feeling'=> $request->input('feeling'),
            'location_name' => $request->input('location'),
        ]);    
        $mediaList = [];
        $docFile = null;       
        foreach ($parsedFiles as $item) {
            $file = $item['file'];
            $filename = $file->hashName();
            $file->storeAs('posts/media', $filename, 'public');
            PostMedia::create([
            'post_id'=> $post->id,
            'media_url'=>$filename,
            'media_type'=> $item['type'],
            ]);
            $fullUrl = asset('storage/posts/media/' . $filename); 
            if ($item['type'] === 'document') {
                    $docFile = [
                        'name' => $file->getClientOriginalName(),
                        'ext' => $item['ext'],
                        'size' => round($item['size_mb'], 1) . ' MB',
                        'url' => $fullUrl,
                    ];
            }
            else 
            {
                
                $mediaList[] = [
                    'type' => $item['type'],
                    'url' => $fullUrl,
                ];
            }
            
        }

        $postData = PostFormatter::forCreated($post, $user, $mediaList, $docFile);

        // $postData = [
            
        //      'id' => $post->id,
        //     'author_id' => $user->id,
        //     'author' => $user->name,
        //     'avatar' =>$user->avatar_url,
        //     'time' =>'Just now',
        //      'audience' => $post->privacy,
        //     'text' =>$post->caption,
        //      'feeling' => $post->feeling ? 'feeling ' . ucfirst($post->feeling) : null,
             
        //     'location'=> $post->location_name,
        //     'media' =>$mediaList,
        //     'document'=> $docFile,
        //     'likes' => 0,
        //     'liked' => false,
        //     'user_reaction' => null,
        //     'top_reactions' =>[],
        //      'reaction_counts'=> [],
        //     'comments_count'=> 0,
        //     'shares'=>0,
        //     'comments' => [],
            
        // ];

        $html = view('frontend.partials.post-card', ['post' => $postData])->render();
        return response()->json(['message' => 'Post created successfully!', 'html' => $html, ]);
    } 
    catch (\Exception $e) { SmartLog::throttledError('Post Creation Error: ' . $e->getMessage());
        return response()->json(['message' => 'Something went wrong while posting.'], 500);
    }
}


public function destroy($id)
{
   try{   
        $post = Post::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        DB::transaction(function () use ($post) { $post->delete(); });
        return response()->json([ 'status' => 200,
            'message' => 'Post deleted successfully.',
        ]);
   }
    catch (ModelNotFoundException $e)  { return response()->json(['message' => 'Post not found or already deleted.'], 404); } 
     catch (\Exception $e){
        SmartLog::throttledError('Post Delete Error: ' . $e->getMessage()); 
        return response()->json(['message' => 'Unable to delete post right now.'], 500);
     }
        
}
    
    
public function update(Request $request, $id)
{

$validator = Validator::make($request->all(), [
    'content'=>'nullable|string|max:5000',
    'privacy' => 'sometimes|required|in:public,friends,private',
]);

if ($validator->fails()) {
  return response()->json(['message' => $validator->errors()->first()], 422);
}

try {
    $post = Post::where('id', $id)
    ->where('user_id', auth()->id())
    ->firstOrFail();

    if ($request->has('content')) {
        $newContent = trim((string) $request->input('content', ''));

        if ($newContent === '' && !$post->media()->exists()){
           return response()->json([
            'message' => 'A text-only post cannot be empty. Please write something or delete the post.', ], 422);
        }
        $post->caption = $newContent !== '' ? $newContent : null;
    }
    

    if ($request->filled('privacy')) { $post->privacy = $request->input('privacy');}
    $post->save();
    
    $rawText = $post->caption ?? '';

    return response()->json([
        'status'  => 200,
        'message' => 'Post updated successfully.',
        'raw'     => $rawText,
        'html'    => PostFormatter::linkifyCaption($rawText),
        'privacy' => $post->privacy,
        'icon'    => config('posts.privacy.' . $post->privacy . '.icon', 'fa-earth-asia'),
    ]);
}
catch (ModelNotFoundException $e) {
    
    return response()->json(['message' => 'Post not found.'], 404);
} 

catch (\Exception $e) {
    SmartLog::throttledError('Post Update Error: ' . $e->getMessage());
    return response()->json(['message' => 'Unable to update post right now.'], 500);
}

}
    
    public function toggleLike(Request $request)
    {
    $validator = Validator::make($request->all(), [
        'post_id' =>'required|integer|exists:posts,id',    
        'reaction' => 'nullable|string|in:like,love,haha,wow,sad,angry,remove',  
    ]);
    
    if ($validator->fails()) {
      return response()->json(['message' => $validator->errors()->first()], 422);
    }
    
    try{
        $userId = auth()->id();
        $postId = (int) $request->input('post_id');
        $reaction = $request->input('reaction');
    
        $result = DB::transaction(function () use ($postId, $userId, $reaction) 
        {
            $post = Post::where('id', $postId)->lockForUpdate()->firstOrFail();
            if ($post->privacy === 'private' && (int) $post->user_id !== (int) $userId) { return null; }  
    
            $existing = PostLike::where('post_id', $post->id)
              ->where('user_id', $userId)
              ->first();
    
            $currentReaction = null;
    
            if ($reaction === 'remove' || empty($reaction)) {
                if ($existing) {
                    $existing->delete();
                }
            }
            else 
            {
                if ($existing) {
                    $existing->likes_type = $reaction;
                    $existing->save();
                } 
                else{
                    PostLike::create([
                        'user_id'=> $userId,
                        'post_id'=> $post->id,
                        'likes_type' => $reaction,
                    ]);
                    
                }
                
                $currentReaction = $reaction;
            }
            $rows = PostLike::where('post_id', $post->id)
                    ->whereHas('user', function ($q) {
                        $q->whereNull('deleted_at')->where('is_banned', false);
                    }) ->selectRaw('likes_type, count(*) as total')->groupBy('likes_type') ->orderByDesc('total') ->get();

            $counts = [];
            $totalLikes = 0;
    
            foreach ($rows as $row) {
             $cnt = (int) $row->total;
             $counts[$row->likes_type] = $cnt;
             $totalLikes += $cnt;   
            }
            // update count directly so updated_at doesn't change
            DB::table('posts') ->where('id', $post->id)
            ->update(['likes_count' => $totalLikes]);
    
            return [ 'status' => 200, 'user_reaction' => $currentReaction,  'likes_count' => $totalLikes, 'top_reactions' => array_slice(array_keys($counts), 0, 3), 'reaction_counts' => $counts,
            ];
            
        });
    
        if ($result === null) {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }
    
        return response()->json($result);
    } 
    catch (\Exception $e) {
        SmartLog::throttledError('Post Reaction Error: ' . $e->getMessage());
         return response()->json(['message'  => 'Could not update reaction.'], 500);
    }
    }
    
    public function getLikesData($id)
    {
    
    
    try{
    $userId = auth()->id();
    $post = Post::findOrFail($id);
    
    if ($post->privacy === 'private' && (int) $post->user_id !== (int) $userId) {
        return response()->json(['message' => 'Unauthorized access.'], 403);
    }
    
    $likes = PostLike::with('user.userInfo')
    ->where('post_id', $post->id)
    ->whereHas('user', function ($q) {
        $q->whereNull('deleted_at')
            ->where('is_banned', false)
            ->where('account_status', 'active');
    })
    ->orderBy('id', 'desc')
    ->get();
    
    $followingLookup = Follower::where('follower_id', $userId)->pluck('following_id')->flip()->all();
    
    
    $counts = [];
    $usersList = [];
    foreach ($likes as $like){
        if (!$like->user) { continue;}
        $type = $like->likes_type ?: 'like';
        $counts[$type] = ($counts[$type] ?? 0) + 1;
        $likerId = (int) $like->user->id;
    
        $usersList[] = [
            'id' =>  $likerId,
             'name'=> $like->user->name,
            'username' => $like->user->username,
            'avatar' =>$like->user->avatar_url ?? asset('frontend/images/default-avatar.svg'),
            'reaction'=>  $type,
             'is_self'=>  $likerId === (int) $userId,
            'is_following' => isset($followingLookup[$likerId]),
        ];
    }
    
    
    arsort($counts);
    return response()->json([
      'status' => 200, 'total' => count($usersList),
        'counts' => $counts, 'users' => $usersList,
    ]);
    } catch (ModelNotFoundException $e) {
    return response()->json(['message' => 'Post not found.'], 404);
    } catch (\Exception $e) {
    SmartLog::throttledError('Fetch Likes List Error: ' . $e->getMessage());
    return response()->json(['message' => 'Unable to load reactions list.'], 500);
    }
    }
    
}

