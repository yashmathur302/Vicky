<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ResetPasswordRequest;
use App\Models\SecuritySetting;
use App\Services\Admin\Auth\AdminAuthService;
use App\Support\SmartLog;
use Illuminate\Http\Request;

class ResetPasswordController extends Controller
{
    public function __construct(private AdminAuthService $auth)
    {
    }

    public function showResetForm(Request $request, string $token)
    {
        $email = normalize_email($request->email);
        $linkStatus = $this->auth->checkResetLink($email, $token, startTimer: true);

        if ($linkStatus === 'invalid') {
            return redirect()->route('admin.forgot.password.index')
                ->with('error', 'The password reset link has expired or is invalid. Please request a new one.');
        }

        if ($linkStatus === 'timeout') {
            return redirect()->route('admin.forgot.password.index')
                ->with('error', 'Your password reset session expired ' . $this->clickWindow() . ' seconds after opening the link. Please request a new one.');
        }

        return view('admin.auth.reset-password', compact('token', 'email'));
    }

    public function reset(ResetPasswordRequest $request)
    {
        $email = normalize_email($request->email);
        $linkStatus = $this->auth->checkResetLink($email, $request->token, startTimer: false);

        if ($linkStatus === 'invalid') {
            return response()->json([
                'message' => 'Your session has expired. Please request a new link.',
                'redirect' => route('admin.forgot.password.index'),
            ], 422);
        }

        if ($linkStatus === 'timeout') {
            return response()->json([
                'message' => 'Your session expired because it took longer than ' . $this->clickWindow() . ' seconds to submit. Please request a new link.',
                'redirect' => route('admin.forgot.password.index'),
            ], 422);
        }

        try {
            $changed = $this->auth->resetPassword($email, $request->token, $request->password, $request->boolean('logout_all_devices'));
        } catch (\Exception $e) {
            SmartLog::throttledError('Password Reset Error: ' . $e->getMessage(), [], 60);

            return response()->json(['message' => 'Something went wrong. Please try again.'], 500);
        }

        if (! $changed) {
            return response()->json(['message' => 'Your new password cannot be exactly the same as your current password.'], 422);
        }

        return response()->json([
            'message' => 'Password reset successfully! Redirecting...',
            'redirect' => route('admin.auth.login'),
        ]);
    }

    private function clickWindow(): int
    {
        return SecuritySetting::valueOf('admin_reset_click_window', 60);
    }
}
