<?php

namespace App\Repositories;

use App\Models\PasswordResetHistory;

class PasswordResetHistoryRepository
{
    // Older links that were never used are marked as replaced by the new one
    public function supersedePending(int $userId): void
    {
        PasswordResetHistory::where('user_id', $userId)
            ->where('status', PasswordResetHistory::STATUS_PENDING)
            ->update(['status' => PasswordResetHistory::STATUS_SUPERSEDED]);
    }

    public function recordRequest(int $userId, string $token, string $ipAddress): PasswordResetHistory
    {
        return PasswordResetHistory::create([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'ip_address' => $ipAddress,
            'status' => PasswordResetHistory::STATUS_PENDING,
        ]);
    }

    public function markCompleted(int $userId, string $token): void
    {
        PasswordResetHistory::where('user_id', $userId)
            ->where('token_hash', hash('sha256', $token))
            ->where('status', PasswordResetHistory::STATUS_PENDING)
            ->update(['status' => PasswordResetHistory::STATUS_COMPLETED]);
    }

    public function markExpired(string $token): void
    {
        PasswordResetHistory::where('token_hash', hash('sha256', $token))
            ->where('status', PasswordResetHistory::STATUS_PENDING)
            ->update(['status' => PasswordResetHistory::STATUS_EXPIRED]);
    }
}