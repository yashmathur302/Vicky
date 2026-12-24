<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ForgotPasswordRequest;
use App\Services\Admin\Auth\AdminAuthService;

class ForgotPasswordController extends Controller
{
    public function __construct(private AdminAuthService $auth)
    {
    }

    public function getForgotPassword()
    {
        return view('admin.auth.forgot-password');
    }

    public function postForgotPassword(ForgotPasswordRequest $request)
    {
        $request->ensureIsNotRateLimited();

        $this->auth->sendResetLink($request->email);

        $request->hitRateLimiter();

        return response()->json([
            'message' => "If this email is correct, you'll get the reset link.",
            'redirect' => route('admin.auth.login'),
        ]);
    }
}
