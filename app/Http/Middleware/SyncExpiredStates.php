<?php

namespace App\Http\Middleware;

use App\Models\PasswordResetHistory;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncExpiredStates
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /* Ye method browser ko response send hone ke BAAD chalta hai*/
    public function terminate(Request $request, Response $response): void
    {
        PasswordResetHistory::syncExpiredStatuses();
        User::syncInactiveStatuses();
    }
}