<?php
// use Illuminate\Support\Facades\Storage;

use Intervention\Image\Facades\Image;

if (!function_exists('uploadFile')) {
    function uploadFile($filename, $cropWidth = null, $cropHeight = null, $folder = 'default', $oldFileName = null, $customFile = null, $forceName = null)

    {

        try {

            $file = $customFile ?? request()->file($filename);

            if (!$file) throw new \Exception("File not found in the request.");



            if ($oldFileName && $oldFileName !== 'default.jpg') {

                $oldFilePath = public_path("uploads/{$folder}/" . $oldFileName);

                if (file_exists($oldFilePath)) @unlink($oldFilePath); 

            }



            // Agar forced naam aaya hai, to wahi use karo ---

            if ($forceName) {

                $newFilename = $forceName;

            } else {

                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

                $cleanName = \Illuminate\Support\Str::slug($originalName);

                $newFilename = $cleanName . '.webp';

            }

            

            $directory = public_path("uploads/{$folder}");

            if (!file_exists($directory)) mkdir($directory, 0777, true);



            $image = Image::make($file);

            if ($cropWidth && $cropHeight) $image->fit($cropWidth, $cropHeight);

            $image->encode('webp', 80);

            

            file_put_contents($directory . '/' . $newFilename, (string) $image);

            return $newFilename;



        } catch (\Throwable $th) {

            \App\Support\SmartLog::throttledError('Image Upload Error: ' . $th->getMessage(), [], 60);

            return null;

        }

    }

}

// For "starts with" searches: % and _ typed by the user are matched literally, not as wildcards
if (!function_exists('escape_like')) {

    function escape_like($value) {

        return addcslashes((string) $value, '\\%_');

    }

}

if (!function_exists('normalize_email')) {

    function normalize_email($email) {

        return strtolower(trim((string) $email));

    }

}

// Ye function plain text lega aur hamesha same hash return karega

if (!function_exists('blind_hash')) {

    function blind_hash($string) {

        if (empty($string)) return null;

        // config('app.key') as salt use kar rahe hain for maximum security

        return hash_hmac('sha256', strtolower(trim($string)), config('app.key'));

    }

}

