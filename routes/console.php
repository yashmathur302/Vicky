<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// One time: cleans the photos and videos uploaded before MediaMetadata was added
Artisan::command('media:strip-metadata', function () {
    $disk = Illuminate\Support\Facades\Storage::disk('public');

    foreach ($disk->files('posts/media') as $file) {
        try {
            App\Support\MediaMetadata::strip($disk->path($file));
        } catch (\Throwable $e) {
            $this->warn("Skipped {$file}: {$e->getMessage()}");
        }
    }

    $this->info('Done.');
});
