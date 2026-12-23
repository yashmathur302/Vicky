<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

// Rows are keyed by the hashed email, never the plain email
class PasswordResetRepository
{
    public function find(string $email): ?object
    {
        return DB::table('password_reset_tokens')->where('email', blind_hash($email))->first();
    }

    public function save(string $email, string $hashedToken): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => blind_hash($email)],
            ['token' => $hashedToken, 'created_at' => now()]
        );
    }

    public function delete(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', blind_hash($email))->delete();
    }
}
