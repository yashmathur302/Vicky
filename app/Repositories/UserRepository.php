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

    // Deleted accounts (with a different email) give their username back, so a new user can take it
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

    public function save(User $user): User
    {
        $user->save();

        return $user;
    }
}