<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Carbon\Carbon;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'user_role',
        'session',
        'browser',
        'ip_address',
        'operating_system',
        'last_login',
        'account_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'verification_reminder_sent_at'     => 'datetime',
            'email_verified_at'                 => 'datetime',
            'password'                          => 'hashed',
            'is_banned'                         => 'boolean',
            'last_login'                        => 'datetime',
            'email'                             => 'encrypted',
            'session'                           => 'encrypted',
            'browser'                           => 'encrypted',
            'ip_address'                        => 'encrypted',
            'operating_system'                  => 'encrypted',

        ];
    }
    
    protected static function booted()
    {
        static::saving(function ($user) {
            if ($user->isDirty('email') && !empty($user->email)) {
                $user->email_hash = blind_hash($user->email);
            }
        });

        // Kahin se bhi user Soft-delete ho, DB me status 'inactive' Kardenge
        static::deleted(function ($user) {
            if ($user->trashed() && $user->account_status !== 'inactive') {
                self::withTrashed()
                    ->whereKey($user->id)
                    ->update(['account_status' => 'inactive']);
            }
        });
    }

    // protected static function booted()
    // {
    //     static::saving(function ($user) {
    //         // Agar email set hua hai, to uska hash bana kar email_hash me daal do
    //         if ($user->isDirty('email') && !empty($user->email)) {
    //             $user->email_hash = blind_hash($user->email);
    //         }
    //         // Same for username
    //         // if ($user->isDirty('username') && !empty($user->username)) {
    //         //     $user->username_hash = blind_hash($user->username);
    //         // }
    //     });
    // }

    // Users whose role can log in to the admin panel (roles.is_admin)
    public function scopeAdmins($query)
    {
        return $query->whereIn('user_role', Role::adminNames());
    }

    public function scopeNonAdmins($query)
    {
        return $query->whereNotIn('user_role', Role::adminNames());
    }

    // Password rules used by register, reset and the admin user forms
    public static function passwordRules(): array
    {
        return [
            Password::min(8)->max(20)->mixedCase()->numbers()->symbols(),
            'regex:/^\S*$/', // no spaces
        ];
    }

    /*
     * Ends every session of this user: a new remember token stops old "remember me" cookies,
     * and the user's rows in the sessions table are removed. The caller still has to save().
     */
    public function signOutEverywhere(): void
    {
        $this->setRememberToken(Str::random(60));

        if (session()->getHandler() instanceof DatabaseSessionHandler) {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $this->id)
                ->delete();
        }
    }

    public function isAdmin(): bool
    {
        return in_array($this->user_role, Role::adminNames());
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'user_role', 'name');
    }

    /* Relationships */

    public function getAvatarUrlAttribute(): string
    {
        $relative = 'uploads/users/profile/profile_' . $this->getKey() . '.webp';
        $absolute = public_path($relative);

        return is_file($absolute)
            ? asset($relative) . '?v=' . filemtime($absolute)
            : asset('frontend/images/default-avatar.svg');
    }

    /* User has one UserInfo profile. */
    public function userInfo()
    {
        return $this->hasOne(UserInfo::class);
    }

    /*User can create many Posts. */
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    /* User can create many Blogs.*/
    public function blogs()
    {
        return $this->hasMany(Blog::class);
    }

    /*User can create many Groups. Custom foreign key 'creator_user_id' is used.*/
    public function createdGroups()
    {
        return $this->hasMany(Group::class, 'creator_user_id');
    }

    /* User can create many Pages. Custom foreign key 'creator_id' is used.*/
    public function createdPages()
    {
        return $this->hasMany(Page::class, 'creator_id');
    }

    /* Followers Relationship (Self-Referencing Many-to-Many). Users that are following THIS user. */
    public function followers()
    {
        return $this->belongsToMany(User::class, 'followers', 'following_id', 'follower_id')
                    ->withTimestamps();
    }

    /* Following Relationship (Self-Referencing Many-to-Many). Users that THIS user is following.*/
    public function following()
    {
        return $this->belongsToMany(User::class, 'followers', 'follower_id', 'following_id')
                    ->withTimestamps();
    }
    
    /*Friends Relationship (Self-Referencing Many-to-Many).Assuming friends are stored with sender_id and receiver_id.*/
    public function sentFriendRequests()
    {
        return $this->hasMany(Friend::class, 'sender_id');
    }

    public function receivedFriendRequests()
    {
        return $this->hasMany(Friend::class, 'receiver_id');
    }

    /* The pages followed by the user.*/
    public function followedPages()
    {
        return $this->hasMany(PageFollower::class);
    }

    public static function syncInactiveStatuses(bool $force = false): void
    {
        if (!$force && !Cache::add('sync_user_account_statuses', true, 60)) {
            return;
        }

        if ($force) {
            Cache::put('sync_user_account_statuses', true, 60);
        }

        $cutoff = now()->subHours(24);

        self::withTrashed()
            ->nonAdmins()
            ->where('account_status', 'active')
            ->where(function ($query) use ($cutoff) {
                $query->whereNotNull('deleted_at')
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->whereNotNull('last_login')
                          ->where('last_login', '<', $cutoff);
                    })
                    ->orWhere(function ($q) use ($cutoff) {
                        $q->whereNull('last_login')
                          ->where('created_at', '<', $cutoff);
                    });
            })
            ->update(['account_status' => 'inactive']);
    }
    
    // public function getAccountStatusAttribute()
    // {
       
    //     if ($this->user_role === 'admin') {
    //         return 'active';
    //     }

    //     $timeLimit = now()->subDays(1);

    //     // Agar account soft delete ho chuka hai
    //     if ($this->deleted_at !== null) {
    //         return 'inactive';
    //     }

    //     // Agar pichle 2 minute me login kiya hai
    //     if ($this->last_login && $this->last_login >= $timeLimit) {
    //         return 'active';
    //     }

    //     // Agar account naya hai (kabhi login nahi kiya) par grace period me hai
    //     if (is_null($this->last_login) && $this->created_at >= $timeLimit) {
    //         return 'active';
    //     }

    //     // Baaki sab conditions me inactive
    //     return 'inactive';
    // }
}