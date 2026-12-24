<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\FrontendForgotPasswordRequest;
use App\Services\Frontend\Auth\ForgotPasswordService;
use App\Support\ClientInfo;

class ForgotPasswordController extends Controller
{
    public function __construct(private ForgotPasswordService $forgotPasswordService)
    {
    }

    public function create()
    {
        return view('frontend.auth.forgot-password');
    }

    public function store(FrontendForgotPasswordRequest $request)
    {
        $request->ensureIsNotRateLimited();

        $this->forgotPasswordService->sendResetLink(
            normalize_email($request->input('email')),
            ClientInfo::getRealIp($request)
        );

        $request->hitRateLimiter();

        return response()->json([
            'message' => "If this email is correct, you'll get the reset link.",
            'redirect' => route('login'),
        ]);
    }
}