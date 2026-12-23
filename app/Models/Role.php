<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'name',
        'label',
        'is_admin',
    ];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
        ];
    }

    protected static function booted()
    {
        // When roles change, drop the cached list
        static::saved(fn () => Cache::forget('admin_role_names'));
        static::deleted(fn () => Cache::forget('admin_role_names'));
    }

    public function users()
    {
        return $this->hasMany(User::class, 'user_role', 'name');
    }

    // Names of roles that can log in to the admin panel, e.g. ['admin']
    public static function adminNames(): array
    {
        return Cache::rememberForever('admin_role_names', function () {
            return self::where('is_admin', true)->pluck('name')->all();
        });
    }
}
