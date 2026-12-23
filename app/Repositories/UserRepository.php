<?php

namespace App\Repositories;

use App\Models\User;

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


    public function save(User $user): User
    {
        $user->save();

        return $user;
    }
}