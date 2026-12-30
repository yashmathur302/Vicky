<?php

namespace App\Services\Frontend\Auth;

use App\Models\LoginHistory;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Support\ClientInfo;
use App\Support\SmartLog;
use Illuminate\Http\Request;

class LoginTrackingService
{
    public function __construct(private UserRepository $users)
    {
    }

    // Tracking should never stop a login, so we are only logging the errors
    public function record(Request $request, User $user): void
    {
        try {
            $clientInfo = ClientInfo::extract($request);
            $currentIp = ClientInfo::getRealIp($request);

            $user->ip_address = $currentIp;
            $user->browser = $clientInfo['browser'];
            $user->operating_system = $clientInfo['operating_system'];
            $user->last_login = now();
            $user->account_status = 'active';
            $user->session = $request->session()->getId();
            $this->users->save($user);

            LoginHistory::create([
                'user_id' => $user->id,
                'ip_address' => $currentIp,
                'browser' => $clientInfo['browser'],
                'operating_system' => $clientInfo['operating_system'],
            ]);
        } catch (\Throwable $e) {
            SmartLog::throttledError('Login Tracking Failed: ' . $e->getMessage(), [], 60);
        }
    }
}