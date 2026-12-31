<?php

namespace App\Repositories;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class UserRepository
{
    public function emailExists(string $email): bool
    {
        return User::where('email_hash', blind_hash($email))->exists();
    }

    public function findDeletedByEmail(string $email): ?User
    {
        return User::onlyTrashed()->where('email_hash', blind_hash($email))->first();
    }

    public function freeUsernameFromDeleted(string $username, string $email): void
    {
        User::onlyTrashed()
            ->where('username', $username)
            ->where('email_hash', '!=', blind_hash($email))
            ->each(function (User $oldUser) {
                $oldUser->username .= '_del_' . $oldUser->id;
                $oldUser->saveQuietly();
            });
    }

    // Only normal users can log
    public function findForLogin(string $loginId): ?User
    {
        $query = User::where('user_role', 'user');

        if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
            return $query->where('email_hash', blind_hash($loginId))->first();
        }

        return $query->where('username', $loginId)->first();
    }
    
    // Frontend accounts only
    public function findUserByEmail(string $email): ?User
    {
        return User::where('user_role', 'user')->where('email_hash', blind_hash($email))->first();
    }


    public function save(User $user): User
    {
        try {
            $user->save();
        } catch (UniqueConstraintViolationException $e) {
            // Someone else took it after the form check (requests sent at the same moment)
            $field = str_contains($e->getMessage(), 'users_email_hash_unique') ? 'email' : 'username';

            throw ValidationException::withMessages([$field => "The {$field} has already been taken."]);
        }

        return $user;
    }

    // Admin login accepts either an email or a username
    public function findAdminByLogin(string $loginId): ?User
    {
        $query = User::admins();

        if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
            return $query->where('email_hash', blind_hash($loginId))->first();
        }

        return $query->where('username', $loginId)->first();
    }

    public function findAdminByEmail(string $email): ?User
    {
        return User::admins()->where('email_hash', blind_hash($email))->first();
    }

    // Email is used by another account, including deleted ones (those can still be restored)
    public function emailTakenByOther(string $email, int $userId): bool
    {
        return User::withTrashed()
            ->where('email_hash', blind_hash($email))
            ->whereKeyNot($userId)
            ->exists();
    }

    /* ---------- Admin user management ---------- */

    public function list(?string $search, bool $bannedOnly = false)
    {
        return User::with('userInfo')
            ->nonAdmins()
            ->when($bannedOnly, fn ($query) => $query->where('is_banned', 1))
            ->when($search, fn ($query) => $query->where('name', 'like', $search . '%'))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    public function findManageable(int $id): User
    {
        return User::with('userInfo')->nonAdmins()->findOrFail($id);
    }

    public function loginHistory(int $userId)
    {
        return LoginHistory::where('user_id', $userId)->orderBy('created_at', 'desc')->paginate(5);
    }
}
