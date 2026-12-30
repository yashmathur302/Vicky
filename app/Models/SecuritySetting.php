<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SecuritySetting extends Model
{
    protected $table = 'security_settings';

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
        ];
    }

    protected static function booted()
    {
        // When the admin panel changes a value, drop the cached copy
        static::saved(fn () => Cache::forget('security_settings'));
        static::deleted(fn () => Cache::forget('security_settings'));
    }

    // All settings as [key => value], cached so login doesn't query the table each time.
    // Only for a minute, so a value changed directly in the database is picked up too.
    public static function allValues(): array
    {
        return Cache::remember('security_settings', 60, function () {
            return self::pluck('value', 'key')->map(fn ($value) => (int) $value)->all();
        });
    }

    // $default is used if the row is missing, so auth keeps working on a database without the setting
    public static function valueOf(string $key, int $default): int
    {
        return self::allValues()[$key] ?? $default;
    }
}
