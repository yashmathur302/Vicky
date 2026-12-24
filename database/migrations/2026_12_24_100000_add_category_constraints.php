<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Events pointing to a deleted category lose the category, so the foreign key can be added
        DB::table('events')
            ->whereNotNull('category_id')
            ->whereNotIn('category_id', DB::table('categories')->select('id'))
            ->update(['category_id' => null]);

        // Fill missing slugs, keeping them unique (study, study-2, ...)
        foreach (DB::table('categories')->whereNull('slug')->orWhere('slug', '')->get() as $category) {
            $base = Str::slug($category->name) ?: 'category';
            $slug = $base;
            $n = 2;

            while (DB::table('categories')->where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = $base . '-' . $n++;
            }

            DB::table('categories')->where('id', $category->id)->update(['slug' => $slug]);
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('name');
        });

        // A category that still has events can't be deleted, now also enforced by the database
        Schema::table('events', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });
    }
};
