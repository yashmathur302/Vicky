<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\PostLike;
use App\Models\PostMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    use HasFactory;

    protected $table = 'posts';

    protected $fillable = [
        'user_id',
        'group_id',
        'page_id',
        'event_id',
        'tagged_user_id',
        'post_type',
        'caption',
        'privacy',
        'feeling',
        'link',
        'location_name',
        'likes_count',
        'comments_count',
        'share_count',
    ];

    /**
     * Disable the 'updated_at' timestamp since it doesn't exist in the table.
     */
    const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'likes_count' => 'integer',
            'comments_count' => 'integer',
            'share_count' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Post belongs to a User (Creator/Author).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Post can belong to a Group (if posted inside a group).
     */
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Post can belong to a Page (if posted on a page timeline).
     */
    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * Post can have a tagged User.
     */
    public function taggedUser()
    {
        return $this->belongsTo(User::class, 'tagged_user_id');
    }

    /**
     * Post has many Media items (images/videos attached).
     */
    public function media()
    {
        return $this->hasMany(PostMedia::class);
    }

    /**
     * Post has many Comments.
     */
    public function comments()
    {
        return $this->hasMany(PostComment::class);
    }

    /**
     * Post has many Likes/Reactions.
     */
    public function likes()
    {
        return $this->hasMany(PostLike::class); 
    }

    /**
     * Post has many Shares.
     */
    public function shares()
    {
        return $this->hasMany(PostShare::class);
    }
    
    /**
     * Post can belong to an Event (if posted inside an event discussion).
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }
    
    protected static function booted()
    {
        static::deleting(function ($post) {
            // 1. Valid file paths collect karo (empty values ignore hongi)
            $mediaPaths = PostMedia::where('post_id', $post->id)
                ->whereNotNull('media_url')
                ->where('media_url', '!=', '')
                ->pluck('media_url')
                ->map(fn ($file) => 'posts/media/' . ltrim($file, '/'))
                ->all();

            // 2. Related DB records delete karo
            PostMedia::where('post_id', $post->id)->delete();
            PostLike::where('post_id', $post->id)->delete();

            // PostComment::where('post_id', $post->id)->delete();
            // PostShare::where('post_id', $post->id)->delete();

            // 3. DB transaction commit hone ke BAAD hi disk se files delete karo (1 batch call)
            if (!empty($mediaPaths)) {
                DB::afterCommit(function () use ($mediaPaths) {
                    Storage::disk('public')->delete($mediaPaths);
                });
            }
        });
    }

    // protected static function booted()
    // {
    //     static::deleting(function ($post) {
    //         // 1. Server se actual Physical Files Delete karna
    //         $mediaItems = \App\Models\PostMedia::where('post_id', $post->id)->get();
    //         foreach ($mediaItems as $media) {
    //             // THE FIX: DB me sirf file ka naam hai, toh hum folder path manually add karenge
    //             $filePath = 'posts/media/' . $media->media_url;
                
    //             if (\Illuminate\Support\Facades\Storage::disk('public')->exists($filePath)) {
    //                 \Illuminate\Support\Facades\Storage::disk('public')->delete($filePath);
    //             }
    //         }

    //         // 2. Database se Related Data saaf karna (Cascade Clean)
    //         \App\Models\PostMedia::where('post_id', $post->id)->delete();
    //         \App\Models\PostLike::where('post_id', $post->id)->delete();
            
    //         // \App\Models\PostComment::where('post_id', $post->id)->delete();
    //         // \App\Models\PostShare::where('post_id', $post->id)->delete();
    //     });
    // }
}