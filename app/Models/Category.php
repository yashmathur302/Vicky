<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';

    const STATUSES = ['active', 'inactive'];

    protected $fillable = [
        'name',
        'slug',
        'status',
    ];

    protected static function booted()
    {
        // Slug follows the name: set on create, updated on rename
        static::saving(function (Category $category) {
            if ($category->isDirty('name') || empty($category->slug)) {
                $category->slug = self::uniqueSlug($category->name, $category->id);
            }
        });
    }

    // "Health & Fitness" -> "health-fitness"; adds -2, -3 ... if another category already has it
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $n = 2;

        while (self::where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Category has many events
     */
    public function events()
    {
        return $this->hasMany(Event::class, 'category_id');
    }
}