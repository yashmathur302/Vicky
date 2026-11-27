<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserInfo extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     * (Optional, but good practice since table is plural and model is singular)
     */
    protected $table = 'user_infos';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'profile_picture',
        'cover_image',
        'bio',
        'interests',
        'education',
        'work',
        'social_links',
        'website',
        'facebook_link',
        'instagram_link',
        'linkedin_link',
        'twitter_link',
        'is_private',
        'gender',
        'dob',
        'location',
        'friend_count',
        'follower_count',
        'following_count',
        // 'account_status',
        'last_active_at',
        'is_verified',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Casting JSON columns to arrays automatically
            'interests' => 'array',
            'education' => 'array',
            'work'      => 'array',
            
            // Casting booleans
            'is_private'        => 'boolean',
            'is_verified'       => 'boolean',
            'last_active_at'    => 'datetime',
            
            // Casting dates
            'dob'       => 'encrypted',
            'location'  => 'encrypted',
            'profile_picture' => 'encrypted',
            'cover_image'     => 'encrypted',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * UserInfo belongs to exactly one User.
     * Inverse of the One-to-One relationship.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getProfilePicUrlAttribute()
    {
        //$this->profile_picture call -> Laravel will automatically decrypt
        if (!empty($this->profile_picture)) {
            $path = 'uploads/users/profile/' . $this->profile_picture;
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }
        return asset('uploads/users/profile/default.jpg'); // Fallback
    }

    public function getCoverPicUrlAttribute()
    {
        if (!empty($this->cover_image)) {
            $path = 'uploads/users/cover/' . $this->cover_image;
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }
        return null; 
    }

    // public function getProfilePicUrlAttribute()
    // {
    //     $path = 'uploads/users/profile/profile_' . $this->user_id . '.webp';
    //     if (file_exists(public_path($path))) {
    //         return asset($path);
    //     }
    //     return asset('uploads/users/profile/default.jpg'); // Fallback
    // }

    // public function getCoverPicUrlAttribute()
    // {
    //     $path = 'uploads/users/cover/cover_' . $this->user_id . '.webp';
    //     if (file_exists(public_path($path))) {
    //         return asset($path);
    //     }
    //     return null;
    // }
}