<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');

        if ($guard->check()) {
            $user = $guard->user();

            if ($user->user_role !== 'user') {
                $guard->logout();
                return redirect()->route('login')->with('error', 'Unauthorized access.');
            }

            // Remember Me / Active Browsing fix:
            // Agar user active browse kar raha hai (aur banned nahi hai), toh status 'active' rakho
            if (
                !$user->is_banned &&
                (
                    $user->account_status !== 'active' ||
                    is_null($user->last_login) ||
                    $user->last_login->lte(now()->subMinutes(15))
                )
            ) {
                $user->last_login     = now();
                $user->account_status = 'active';
                $user->save();
            }
        }

        // Baaki 24h+ inactive users ko DB me bulk Sync karenge - 60s throttled
        User::syncInactiveStatuses();

        return $next($request);
    }
}