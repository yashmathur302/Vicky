<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\FrontendResetPasswordRequest;
use App\Services\Frontend\Auth\ResetPasswordService;
use App\Support\SmartLog;
use Illuminate\Http\Request;

class ResetPasswordController extends Controller
{
    public function __construct(private ResetPasswordService $resetPasswordService)
    {
    }

    public function create(Request $request, string $token)
    {
        // A hand-made link like ?email[]=x would otherwise end in a server error
        $email = $request->query('email');
        $email = normalize_email(is_string($email) ? $email : '');

        $linkStatus = $this->resetPasswordService->checkResetLink($email, $token, startWindow: true);

        if ($linkStatus === ResetPasswordService::LINK_INVALID) {
            return redirect()->route('frontend.forgot.password.index')
                ->with('error', 'The reset link has expired or is invalid. Request a new one.');
        }

        if ($linkStatus === ResetPasswordService::WINDOW_EXPIRED) {
            return redirect()->route('frontend.forgot.password.index')
                ->with('error', 'Your password reset session expired ' . $this->resetPasswordService->clickWindow() . ' seconds after opening the link. Please request a new one.');
        }

        return view('frontend.auth.reset-password', compact('token', 'email'));
    }

    public function store(FrontendResetPasswordRequest $request)
    {
        $email = normalize_email($request->input('email'));
        $token = $request->input('token');
        $linkStatus = $this->resetPasswordService->checkResetLink($email, $token);

        if ($linkStatus === ResetPasswordService::LINK_INVALID) {
            return $this->linkExpiredResponse();
        }

        if ($linkStatus === ResetPasswordService::WINDOW_EXPIRED) {
            return response()->json([
                'message' => 'Your session expired because you took longer than ' . $this->resetPasswordService->clickWindow() . ' seconds to submit the new password. Please request a new link.',
                'redirect' => route('frontend.forgot.password.index'),
            ], 422);
        }

        try {
            if ($this->resetPasswordService->isCurrentPassword($email, $request->input('password'))) {
                return response()->json(['message' => 'Your new password cannot be the same as your current password.'], 422);
            }

            // The page asks this first, before showing the "log out of all devices" popup
            if ($request->boolean('check_only')) {
                return response()->noContent();
            }

            $changed = $this->resetPasswordService->resetPassword(
                $email,
                $token,
                $request->input('password'),
                $request->boolean('logout_all_devices')
            );
        } catch (\Throwable $e) {
            SmartLog::throttledError('Frontend Password Reset Error: ' . $e->getMessage(), [], 60);

            return response()->json(['message' => 'Something went wrong. Please try again.'], 500);
        }

        if (! $changed) {
            return $this->linkExpiredResponse();
        }

        return response()->json([
            'message' => 'Password reset successfully! Redirecting...',
            'redirect' => route('login'),
        ]);
    }

    private function linkExpiredResponse()
    {
        return response()->json([
            'message' => 'Your session has expired. Please request a new link.',
            'redirect' => route('frontend.forgot.password.index'),
        ], 422);
    }
}