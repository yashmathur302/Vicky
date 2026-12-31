<?php

namespace App\Services\Admin;

use App\Mail\EmailVerifiedConfirmation;
use App\Mail\UserBannedMail;
use App\Mail\VerifyUserEmail;
use App\Models\Follower;
use App\Models\LoginHistory;
use App\Models\PasswordResetHistory;
use App\Models\Post;
use App\Models\PostLike;
use App\Models\PostMedia;
use App\Models\SecuritySetting;
use App\Models\User;
use App\Models\UserInfo;
use App\Notifications\VerifyEmailReminder;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Support\SmartLog;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class UserService
{
    public function __construct(private PasswordResetRepository $passwordResets, private UserRepository $users)
    {
    }

    public function sendVerificationEmail(User $user): void
    {
        try {
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addSeconds(SecuritySetting::valueOf('verification_link_expiry', 60)),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            Mail::to($user->email)->send(new VerifyUserEmail($user, $verificationUrl));
        } catch (\Throwable $e) {
            SmartLog::throttledError('Admin Verification Mail Failed: ' . $e->getMessage(), [], 60);
        }
    }

    /* ---------- Update ---------- */

    // $data is the validated form plus the checkbox flags from UpdateUserRequest::flags()
    public function update(User $user, array $data): void
    {
        // In case, Toggles the admin did not touch, keep their current value
        $data['email_verified'] ??= (bool) $user->email_verified_at;
        $data['is_banned'] ??= (bool) $user->is_banned;

        $wasBanned = $user->is_banned;
        $email = normalize_email($data['email']);
        $emailChanged = $email !== normalize_email($user->email);
        $isNewlyVerified = false;
        $sendReminder = false;
        $filesToDelete = [];

        DB::transaction(function () use ($user, $data, $email, $emailChanged, $wasBanned, &$isNewlyVerified, &$filesToDelete) {
            $this->users->freeUsernameFromDeleted($data['username'], $email);

        // DB::transaction(function () use ($user, $data, $email, $emailChanged, $wasBanned, &$isNewlyVerified, &$filesToDelete) {
        DB::transaction(function () use ($user, $data, $email, $emailChanged, $wasBanned, &$isNewlyVerified, &$sendReminder, &$filesToDelete) {
            $user->name = $data['name'];
            $user->email = $email;
            $user->username = $data['username'];

            // A new email was never verified, so it always starts unverified
            if ($emailChanged || ! $data['email_verified']) {
                $user->email_verified_at = null;
            } elseif (! $user->email_verified_at) {
                $user->email_verified_at = now();
                $isNewlyVerified = true;
            }

            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }

            $user->is_banned = $data['is_banned'];

            if ($user->is_banned != $wasBanned) {
                $user->admin_ban_decision = $user->is_banned ? 'banned' : 'unbanned';
            }

            // Unverified user: an unban or a new email gives fresh time to verify
            if (! $user->email_verified_at) {
                $sendReminder = $wasBanned && ! $user->is_banned;

                if ($sendReminder) {
                    $user->verification_reminder_sent_at = now();
                } elseif ($emailChanged || $user->isDirty('email_verified_at')) {
                    $user->verification_reminder_sent_at = null;
                }
            }

            // A ban or a new password takes effect on every device right away
            if (($user->is_banned && ! $wasBanned) || ! empty($data['password'])) {
                $user->signOutEverywhere();
            }

            $this->users->save($user);

            $userInfo = UserInfo::firstOrNew(['user_id' => $user->id]);
            $userInfo->bio = $data['bio'] ?? null;
            $userInfo->gender = $data['gender'] ?? null;
            $userInfo->location = $data['location'] ?? null;
            $userInfo->website = $data['website'] ?? null;
            $userInfo->work = $data['work'] ?? null;
            $userInfo->facebook_link = $data['facebook_link'] ?? null;
            $userInfo->instagram_link = $data['instagram_link'] ?? null;
            $userInfo->linkedin_link = $data['linkedin_link'] ?? null;
            $userInfo->twitter_link = $data['twitter_link'] ?? null;
            $userInfo->is_private = $data['is_private'];
            $userInfo->interests = $this->commaList($data['interests'] ?? null);
            $userInfo->education = $this->commaList($data['education'] ?? null);
            $userInfo->dob = ! empty($data['dob']) ? Carbon::createFromFormat('d/m/Y', $data['dob'])->format('Y-m-d') : null;

            $userInfo->profile_picture = $this->updateImage(
                $userInfo->profile_picture, $data['profile_picture'] ?? null, $data['remove_profile_picture'],
                'profile_' . $user->id . '.webp', 'users/profile', 400, 400, $filesToDelete
            );

            $userInfo->cover_image = $this->updateImage(
                $userInfo->cover_image, $data['cover_image'] ?? null, $data['remove_cover_image'],
                'cover_' . $user->id . '.webp', 'users/cover', 1200, 400, $filesToDelete
            );

            $userInfo->save();
        });

        // Removed images go only once the database change is saved
        foreach ($filesToDelete as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        if ($isNewlyVerified) {
            $this->sendMail($user, new EmailVerifiedConfirmation($user), 'Admin Verification Confirmation Mail Failed');
        }

        if ($sendReminder) {
            try {
                $user->notify(new VerifyEmailReminder);
            } catch (\Throwable $e) {
                // null lets the reminder job send it again
                $user->forceFill(['verification_reminder_sent_at' => null])->save();
                SmartLog::throttledError('Unban Reminder Mail Failed: ' . $e->getMessage(), [], 60);
            }
        }

        if ($user->is_banned && ! $wasBanned) {
            $this->sendMail($user, new UserBannedMail($user), 'User Ban Notification Mail Failed');
        }
    }

    // Returns the file name to store: new upload, removed (null), or unchanged
    private function updateImage(?string $current, ?UploadedFile $upload, bool $remove, string $fileName, string $folder, int $width, int $height, array &$filesToDelete): ?string
    {
        if ($upload) {
            // The upload overwrites the same file name, so the old picture needs no separate delete
            if (! uploadFile(null, $width, $height, $folder, null, $upload, $fileName)) {
                throw new \RuntimeException("Image upload to {$folder} failed.");
            }

            return $fileName;
        }

        if ($remove) {
            $filesToDelete[] = public_path("uploads/{$folder}/{$fileName}");

            return null;
        }

        return $current;
    }

    private function commaList(?string $value): ?array
    {
        return filled($value) ? array_map('trim', explode(',', $value)) : null;
    }

    private function sendMail(User $user, $mail, string $errorLabel): void
    {
        try {
            Mail::to($user->email)->send($mail);
        } catch (\Throwable $e) {
            SmartLog::throttledError($errorLabel . ': ' . $e->getMessage(), [], 60);
        }
    }

    /* ---------- Delete ---------- */

    /*
     * Soft deletes the user and removes their posts (with media, likes and comments),
     * their likes and comments on other posts, follows, login and reset history.
     * Post counters on other people's posts are lowered to match.
     */
    public function delete(User $user): void
    {
        $publicFilesToDelete = [];
        $storageMediaToDelete = [];

        DB::transaction(function () use ($user, &$publicFilesToDelete, &$storageMediaToDelete) {
            if ($user->userInfo) {
                foreach (['profile' => 'profile_picture', 'cover' => 'cover_image'] as $folder => $field) {
                    $fileName = $user->userInfo->{$field};

                    if (! empty($fileName) && $fileName !== 'default.jpg') {
                        $publicFilesToDelete[] = public_path("uploads/users/{$folder}/{$fileName}");
                    }
                }

                $user->userInfo()->delete();
            }

            $storageMediaToDelete = $this->deleteOwnPosts($user);
            $this->deleteLikesOnOtherPosts($user);
            $this->deleteCommentsWithReplies($user);

            DB::table('comment_reactions')->where('user_id', $user->id)->delete();

            // Shares are not built yet; when they are, remove the user's shares here and lower share_count

            Follower::where('follower_id', $user->id)->orWhere('following_id', $user->id)->delete();
            LoginHistory::where('user_id', $user->id)->delete();
            PasswordResetHistory::where('user_id', $user->id)->delete();

            if (! empty($user->email)) {
                $this->passwordResets->delete($user->email);
            }

            $user->signOutEverywhere();

            $user->account_status = 'inactive';
            $user->email_verified_at = null;
            $user->remember_token = null;
            $user->session = null;
            $user->save();
            $user->delete();
        });

        foreach ($publicFilesToDelete as $filePath) {
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        if ($storageMediaToDelete) {
            try {
                Storage::disk('public')->delete($storageMediaToDelete);
            } catch (\Throwable $e) {
                SmartLog::throttledError('User Post Media Cleanup Failed: ' . $e->getMessage(), [], 60);
            }
        }
    }

    // Deletes the user's posts and everything on them; returns media files to remove after commit
    private function deleteOwnPosts(User $user): array
    {
        $postIds = Post::where('user_id', $user->id)->pluck('id');

        if ($postIds->isEmpty()) {
            return [];
        }

        $mediaFiles = PostMedia::whereIn('post_id', $postIds)
            ->whereNotNull('media_url')
            ->where('media_url', '!=', '')
            ->pluck('media_url')
            ->map(fn ($file) => 'posts/media/' . ltrim($file, '/'))
            ->all();

        PostMedia::whereIn('post_id', $postIds)->delete();
        PostLike::whereIn('post_id', $postIds)->delete();

        $commentIds = DB::table('post_comments')->whereIn('post_id', $postIds)->select('id');
        DB::table('comment_reactions')->whereIn('comment_id', $commentIds)->delete();
        // unlink first: InnoDB cannot cascade through more than 15 reply levels
        DB::table('post_comments')->whereIn('post_id', $postIds)->update(['parent_id' => null]);
        DB::table('post_comments')->whereIn('post_id', $postIds)->delete();

        Post::whereIn('id', $postIds)->delete();

        return $mediaFiles;
    }

    private function deleteLikesOnOtherPosts(User $user): void
    {
        $likedPostIds = PostLike::where('user_id', $user->id)->pluck('post_id')->unique();

        if ($likedPostIds->isEmpty()) {
            return;
        }

        PostLike::where('user_id', $user->id)->delete();
        $this->decrementPostCounts('likes_count', $likedPostIds->mapWithKeys(fn ($postId) => [$postId => 1]));
    }

    // The user's comments on any post, plus every reply under them (from anyone)
    private function deleteCommentsWithReplies(User $user): void
    {
        $commentIds = DB::table('post_comments')->where('user_id', $user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $frontier = $commentIds;

        while ($frontier) {
            $replies = DB::table('post_comments')->whereIn('parent_id', $frontier)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $frontier = array_values(array_diff($replies, $commentIds));
            $commentIds = array_merge($commentIds, $frontier);
        }

        if (! $commentIds) {
            return;
        }

        // Only comments that are still visible were counted on the post
        $commentsPerPost = DB::table('post_comments')
            ->whereIn('id', $commentIds)
            ->whereNull('deleted_at')
            ->select('post_id', DB::raw('COUNT(*) as total'))
            ->groupBy('post_id')
            ->pluck('total', 'post_id');

        DB::table('comment_reactions')->whereIn('comment_id', $commentIds)->delete();
        // unlink first: InnoDB cannot cascade through more than 15 reply levels
        DB::table('post_comments')->whereIn('id', $commentIds)->update(['parent_id' => null]);
        DB::table('post_comments')->whereIn('id', $commentIds)->delete();
        $this->decrementPostCounts('comments_count', $commentsPerPost);
    }

    // $countsByPost is [post_id => amount]; counters never go below 0
    private function decrementPostCounts(string $column, $countsByPost): void
    {
        foreach ($countsByPost->groupBy(fn ($count) => (int) $count, preserveKeys: true) as $count => $posts) {
            Post::whereIn('id', $posts->keys())->update([
                $column => DB::raw("GREATEST({$column} - {$count}, 0)"),
            ]);
        }
    }
}
