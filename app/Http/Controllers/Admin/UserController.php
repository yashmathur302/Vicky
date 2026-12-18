<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\UserBannedMail;
use App\Mail\VerifyUserEmail;
use App\Models\LoginHistory;
use App\Models\UserInfo;
use App\Support\SmartLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use App\Models\Post;
use App\Models\PostLike;
use App\Models\PostMedia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Mail\EmailVerifiedConfirmation;
use App\Models\PasswordResetHistory;
use Illuminate\Validation\Rules\Password;
use App\Models\Follower;

class UserController extends Controller
{
    public function getList(Request $request)
    {
        User::syncInactiveStatuses(true);

        $query = User::with('userInfo')
        ->where('user_role', '!=', 'admin')
        ->orderBy('created_at', 'desc');

        if ($request->filled('search_name')) {
            $query->where('name', 'like', $request->search_name . '%');
        }
        $users = $query->paginate(15);

        return view('admin.users.list', compact('users'));
    }

    public function getBannedList(Request $request)
    {
        $query = User::with('userInfo')->where('user_role', '!=', 'admin')
        ->where('is_banned', 1)
        ->orderBy('created_at', 'desc');

        if ($request->filled('search_name')) {
            $query->where('name', 'like', $request->search_name . '%');
        }
        $users = $query->paginate(15);

        return view('admin.users.banned_user', compact('users'));
    }

    public function getCreate(Request $request)
    {
        return view('admin.users.create');
    }

    public function postCreate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-zA-Z0-9_]+$/', Rule::unique('users')->whereNull('deleted_at')],
            'email'    => [
                'required', 'string', 'max:255', 'email:rfc,strict',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
                function ($attribute, $value, $fail) {
                    //deleted account with this email restored below
                    if (User::where('email_hash', blind_hash($this->normalizeEmail($value)))->exists()) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::min(8)->max(20)->mixedCase()->numbers()->symbols(), 'regex:/^\S*$/'],
        ], [
            'password.regex' => 'The password must not contain any spaces.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        try {
            $user = DB::transaction(fn () => $this->createOrRestoreUser($request));
        } 
        catch (\Throwable $th) {
            SmartLog::throttledError('User Creation Error: ' . $th->getMessage(), [], 60);
            return response()->json(['message' => 'Failed to create user. Please try again.'], 500);
        }

        $this->sendVerificationEmail($user);
        session()->flash('success', 'User created successfully.');
        return response()->json(['message' => 'User created successfully.', 'status' => 'success']);
    }

    public function getUpdate(Request $request, $id)
    {
        User::syncInactiveStatuses();
        PasswordResetHistory::syncExpiredStatuses(true);

        $user = User::with('userInfo')->where('user_role', '!=', 'admin')->findOrFail($id);
        $loginHistories = LoginHistory::where('user_id', $user->id)->orderBy('created_at', 'desc')->paginate(5);

        return view('admin.users.update', compact('user', 'loginHistories'));
    }

    public function postUpdate(Request $request, $id)
    {
        // Admin accounts are not allowed to manage from this module
        $user = User::where('user_role', '!=', 'admin')->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-zA-Z0-9_]+$/', Rule::unique('users')->ignore($user->id)->whereNull('deleted_at')],
            'email'    => [
                'required', 'string', 'max:255', 'email:rfc,strict',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
                function ($attribute, $value, $fail) use ($user) {
                    // email_hash check
                    $taken = User::withTrashed()
                        ->where('email_hash', blind_hash($this->normalizeEmail($value)))
                        ->whereKeyNot($user->id)
                        ->exists();
                    if ($taken) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'cover_image'     => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'bio'             => 'nullable|string',
            'gender'          => 'nullable|in:male,female,other',
            'dob'             => ['nullable',
                                'date_format:d/m/Y',
                                 'after_or_equal:01/01/1950',
                                'before_or_equal:' . now()->subYears(12)->format('d/m/Y'),
            ],
            'location'       => 'nullable|string|max:255',
            'website'        => 'nullable|url',
            'work'           => 'nullable|string|max:255',
            'facebook_link'  => 'nullable|url',
            'instagram_link' => 'nullable|url',
            'linkedin_link'  => 'nullable|url',
            'twitter_link'   => 'nullable|url',
            'interests'      => 'nullable|string',
            'education'      => 'nullable|string',
            'password'       => ['nullable', 'confirmed', Password::min(8)->max(20)->mixedCase()->numbers()->symbols(), 'regex:/^\S*$/'],
        ], [
            'password.regex'      => 'The password must not contain any spaces.',
            'dob.after_or_equal'  => 'Date of birth cannot be earlier than 1950.',
            'dob.before_or_equal' => 'User must be at least 12 years old to have an account.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $wasBanned = $user->is_banned;
        $isNewlyVerified = false;
        $filesToDelete = [];

        try {
            DB::beginTransaction();

            $user->name     = $request->name;
            $user->email    = $this->normalizeEmail($request->email);
            $user->username = $request->username;

            if (! $request->has('email_verified_at')) {
                $user->email_verified_at = null;
            }elseif (! $user->email_verified_at) {
                $user->email_verified_at = now();
                $isNewlyVerified = true;
            }

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
            }

            $user->is_banned = $request->has('is_banned');

            // A ban or a new password should take effect on every device right away.
            if (($user->is_banned && ! $wasBanned) || $request->filled('password')) {
                $this->signOutEverywhere($user);
            }

            $user->save();

            $userInfo = UserInfo::firstOrNew(['user_id' => $user->id]);
            $userInfo->bio = $request->bio;
            $userInfo->gender= $request->gender;
            $userInfo->location = $request->location;
            $userInfo->website = $request->website;
            $userInfo->work= $request->work;
            $userInfo->facebook_link = $request->facebook_link;
            $userInfo->instagram_link = $request->instagram_link;
            $userInfo->linkedin_link = $request->linkedin_link;
            $userInfo->twitter_link= $request->twitter_link;
            $userInfo->is_private = $request->has('is_private');
            $userInfo->interests = $request->filled('interests') ? array_map('trim', explode(',', $request->interests)) : null;
            $userInfo->education = $request->filled('education') ? array_map('trim', explode(',', $request->education)) : null;
            $userInfo->dob = $request->filled('dob') ? Carbon::createFromFormat('d/m/Y', $request->dob)->format('Y-m-d') : null;

            $profileName = 'profile_' . $user->id . '.webp';
            $profilePath = public_path('uploads/users/profile/' . $profileName);

            if ($request->hasFile('profile_picture')) {
                if (file_exists($profilePath)) {
                    @unlink($profilePath);
                } 
                uploadFile('profile_picture', 400, 400, 'users/profile', null, null, $profileName);
                  $userInfo->profile_picture = $profileName;
            } elseif ($request->remove_profile_picture == 1) {
                $userInfo->profile_picture = null;
                $filesToDelete[] = $profilePath;
            }

            $coverName = 'cover_' . $user->id . '.webp';
            $coverPath = public_path('uploads/users/cover/' . $coverName);

            if ($request->hasFile('cover_image')) {
                if (file_exists($coverPath)) {
                    @unlink($coverPath);
                }
                uploadFile('cover_image', 1200, 400, 'users/cover', null, null, $coverName);
                $userInfo->cover_image = $coverName;
            } elseif ($request->remove_cover_image == 1) {
                $userInfo->cover_image = null;
                $filesToDelete[] = $coverPath;
            }

            $userInfo->save();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            SmartLog::throttledError('User Update Error: ' . $th->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to process your request. Please try again later.'], 500);
        }

        // Removed images
        foreach ($filesToDelete as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        if ($isNewlyVerified) {
            try {
                Mail::to($user->email)->send(new EmailVerifiedConfirmation($user));
            } 
            catch (\Throwable $e) {
                SmartLog::throttledError('Admin Verification Confirmation Mail Failed: ' . $e->getMessage(), [], 60);
            }
        }

        if ($user->is_banned && ! $wasBanned) {
            try 
            {
                Mail::to($user->email)->send(new UserBannedMail($user));
            }catch (\Throwable $e) {
                SmartLog::throttledError('User Ban Notification Mail Failed: ' . $e->getMessage(), [], 60);
            }
        }

        session()->flash('success', 'User updated successfully.');

        return response()->json([
            'message'  => 'Data updated successfully.',
            'redirect' => route('admin.users.list'),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = User::with('userInfo')->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'Failed to delete user. Please try again.');
        }
        if ($user->user_role === 'admin') {
            return redirect()->back()->with('error', 'Admin account cannot be deleted from here.');
        }

        $publicFilesToDelete = [];
        $storageMediaToDelete = [];

        $decrementPostCounts = function (string $column, $countsByPost) {
            foreach ($countsByPost->groupBy(fn ($count) => (int) $count, preserveKeys: true) as $count => $posts) {
                Post::whereIn('id', $posts->keys())->update([
                    $column => DB::raw("GREATEST({$column} - {$count}, 0)"),
                ]);
            }
        };

        DB::beginTransaction();

        try {
            if ($user->userInfo) {
                foreach (['profile' => 'profile_picture', 'cover' => 'cover_image'] as $folder => $field) {
                    $fileName = $user->userInfo->{$field};

                    if (! empty($fileName) && $fileName !== 'default.jpg') {
                        $publicFilesToDelete[] = public_path("uploads/users/{$folder}/{$fileName}");
                    }
                }

                $user->userInfo()->delete();
            }

            $userPostIds = Post::where('user_id', $user->id)->pluck('id');

            if ($userPostIds->isNotEmpty()) {
                $storageMediaToDelete = PostMedia::whereIn('post_id', $userPostIds)
                ->whereNotNull('media_url')
                ->where('media_url', '!=', '')
                ->pluck('media_url')
                ->map(fn ($file) => 'posts/media/' . ltrim($file, '/'))
                ->all();

                PostMedia::whereIn('post_id', $userPostIds)->delete();
                PostLike::whereIn('post_id', $userPostIds)->delete();

                $postCommentIds = DB::table('post_comments')->whereIn('post_id', $userPostIds)->select('id');
                DB::table('comment_reactions')->whereIn('comment_id', $postCommentIds)->delete();
                DB::table('post_comments')->whereIn('post_id', $userPostIds)->delete();

                // FOR FUTURE 
                // DB::table('post_shares')->whereIn('post_id', $userPostIds)->delete();

                Post::whereIn('id', $userPostIds)->delete();
            }

            //likes on other people s posts
            $likedPostIds = PostLike::where('user_id', $user->id)->pluck('post_id')->unique();

            if ($likedPostIds->isNotEmpty()) {
                PostLike::where('user_id', $user->id)->delete();
                $decrementPostCounts('likes_count', $likedPostIds->mapWithKeys(fn ($postId) => [$postId => 1]));
            }

            //comments on other people posts, together with every reply under them
            $commentIds = DB::table('post_comments')->where('user_id', $user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $frontier = $commentIds;

            while ($frontier) {
                $replies = DB::table('post_comments')->whereIn('parent_id', $frontier)->pluck('id')->map(fn ($id) => (int) $id)->all();
                $frontier = array_values(array_diff($replies, $commentIds));
                $commentIds = array_merge($commentIds, $frontier);
            }

            if ($commentIds) {
                //only comments that are still visible were counted on the post
                $commentsPerPost = DB::table('post_comments')
                    ->whereIn('id', $commentIds)
                    ->whereNull('deleted_at')
                    ->select('post_id', DB::raw('COUNT(*) as total'))
                    ->groupBy('post_id')
                    ->pluck('total', 'post_id');

                DB::table('comment_reactions')->whereIn('comment_id', $commentIds)->delete();
                DB::table('post_comments')->whereIn('id', $commentIds)->delete();
                $decrementPostCounts('comments_count', $commentsPerPost);
            }

            DB::table('comment_reactions')->where('user_id', $user->id)->delete();

            //FOR FUTURE shares of other people postss
            // $sharesPerPost = DB::table('post_shares')
            //     ->where('user_id', $user->id)
            //     ->select('post_id', DB::raw('COUNT(*) as total'))
            //     ->groupBy('post_id')
            //     ->pluck('total', 'post_id');

            // if ($sharesPerPost->isNotEmpty()) {
            //     DB::table('post_shares')->where('user_id', $user->id)->delete();
            //     $decrementPostCounts('share_count', $sharesPerPost);
            // }

            Follower::where('follower_id', $user->id)->orWhere('following_id', $user->id)->delete();
            LoginHistory::where('user_id', $user->id)->delete();
            PasswordResetHistory::where('user_id', $user->id)->delete();

            if (! empty($user->email)) {
                DB::table('password_reset_tokens')->where('email', blind_hash($this->normalizeEmail($user->email)))->delete();
            }

            $this->signOutEverywhere($user);

            // Soft delete
            $user->account_status    = 'inactive';
            $user->email_verified_at = null;
            $user->remember_token    = null;
            $user->session           = null;
            $user->save();
            $user->delete();

            DB::commit();
        }
        catch (\Throwable $e) 
        {
            DB::rollBack();
            SmartLog::throttledError('User Deletion Failed: ' . $e->getMessage(), [], 60);
            return redirect()->back()->with('error', 'Failed to delete user. Please try again.');
        }

        foreach ($publicFilesToDelete as $filePath) {
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        if ($storageMediaToDelete) {
            try {
                Storage::disk('public')->delete($storageMediaToDelete);
            } catch (\Throwable $fileError) {
                SmartLog::throttledError('User Post Media Cleanup Failed: ' . $fileError->getMessage(), [], 60);
            }
        }

        return redirect()->back()->with('success', 'User and all associated data deleted successfully.');
    }

    private function createOrRestoreUser(Request $request): User
    {
        $email     = $this->normalizeEmail($request->email);
        $emailHash = blind_hash($email);

        User::onlyTrashed()
            ->where('username', $request->username)
            ->where('email_hash', '!=', $emailHash)
            ->each(function (User $previousOwner) {
                $previousOwner->username .= '_del_' . $previousOwner->id;
                $previousOwner->saveQuietly();
            });

        $user = User::onlyTrashed()->where('email_hash', $emailHash)->first();

        if ($user) {
            $user->restore();
            $user->last_login                    = null;
            $user->email_verified_at             = null;
            $user->verification_reminder_sent_at = null;
        } else {
            $user = new User();
        }
        $user->name           = $request->name;
        $user->email          = $email;
        $user->username       = $request->username;
        $user->password       = Hash::make($request->password);
        $user->user_role      = 'user';
        $user->account_status = 'active';
        $user->save();

        return $user;
    }

    private function sendVerificationEmail(User $user): void
    {
        try {
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(1),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            Mail::to($user->email)->send(new VerifyUserEmail($user, $verificationUrl));
        } catch (\Throwable $e) {
            SmartLog::throttledError('Admin Verification Mail Failed: ' . $e->getMessage(), [], 60);
        }
    }

    private function signOutEverywhere(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        if (session()->getHandler() instanceof DatabaseSessionHandler) {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }

    private function normalizeEmail(mixed $email): string
    {
        return is_string($email) ? strtolower(trim($email)) : '';
    }
}