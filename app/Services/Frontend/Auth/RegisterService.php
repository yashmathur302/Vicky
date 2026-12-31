<?php

namespace App\Services\Frontend\Auth;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterService
{
    public function __construct(private UserRepository $users)
    {
    }

    public function register(array $data): User
    {
        $email = strtolower(trim($data['email']));

        return DB::transaction(function () use ($data, $email) {
            $this->users->freeUsernameFromDeleted($data['username'], $email);

            $user = $this->users->findDeletedByEmail($email);

            if ($user) {
                $user->restore();
                // $user->created_at = now();
                $user->is_banned = false;
                $user->admin_ban_decision = null;
                $user->last_login = null;
                $user->email_verified_at = null;
                $user->verification_reminder_sent_at = null;
                $user->setRememberToken(Str::random(60));
            } else {
                $user = new User();
            }

            $user->name = $data['name'];
            $user->email = $email;
            $user->username = $data['username'];
            $user->password = Hash::make($data['password']);
            $user->user_role = 'user';
            $user->account_status = 'active';

            return $this->users->save($user);
        }, 3); // tries again if MySQL reports a deadlock
    }
}