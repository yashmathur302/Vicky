<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\FrontendReportRequest;
use App\Http\Requests\Frontend\Auth\FrontendResetPasswordRequest;
use App\Mail\EmailVerifiedConfirmation;
use App\Models\PasswordResetHistory;
use App\Models\User;
use App\Support\ClientInfo;
use App\Support\SmartLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\SecurityAlert;
use App\Models\SecuritySetting;
use App\Support\SecurityAlertLink;
use App\Services\EmailService;

class AuthController extends Controller
{

    public function verifyEmail(Request $request, $id, $hash)
    {
    if (! $request->hasValidSignature()) {
        return redirect()->route('login')->with('error', 'Your email verification link has expired or is invalid.');
    }

    $user = User::findOrFail($id);
    $someoneElseSignedIn = Auth::check() && Auth::id() != $user->id;

        if ($user->is_banned) {
            if (Auth::id() == $user->id) {
                $this->logoutCurrentSession($request);
            }

            return redirect()->route('login')->with('error', 'Your account is banned. Verification denied.');
        }

        if (! hash_equals((string) $hash, sha1($user->email))) {
         return redirect()->route('login')->with('error', 'Invalid verification link.');
        }

        if ($user->email_verified_at) {
            if ($someoneElseSignedIn) {
                $this->logoutCurrentSession($request);
            }

            return redirect()->route('login')->with('error', 'This verification link has already been used and is now expired.');
        }

         $user->email_verified_at = now();
        $user->save();

        try {
            Mail::to($user->email)->send(new EmailVerifiedConfirmation($user));
        } catch (\Throwable $e) {
            SmartLog::throttledError('Verification Confirmation Mail Failed: ' . $e->getMessage(), [], 60);
        }

        if (Auth::id() == $user->id) {
            return redirect()->route('home')->with('success', 'Email verified successfully! You can now continue.');
        }
        if ($someoneElseSignedIn) {
            $this->logoutCurrentSession($request);

          return redirect()->route('login')->with('success', 'Email verified successfully! Please log in to your account.');
        }

        return redirect()->route('login')->with('success', 'Email verified successfully! You can now continue.');
    }

    public function resendVerificationEmail(Request $request, EmailService $emailService)
    {
        $user = Auth::user();

        if ($user->email_verified_at) {
         return response()->json(['message' => 'Your email is already verified.'], 400);
        }

        $cooldownKey = 'resend-verification|' . $user->id;

        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $seconds = RateLimiter::availableIn($cooldownKey);

            return response()->json([
                 'message' => "Please wait {$seconds} seconds before requesting another email.",
            ], 429);
        }

        RateLimiter::hit($cooldownKey, SecuritySetting::valueOf('frontend_resend_verification_cooldown', 60));

        if (! $emailService->sendVerificationEmail($user)) {
             RateLimiter::clear($cooldownKey);

            return response()->json(['message'  =>'Failed to send verification email. Please try again later.'], 500);
        }

        return response()->json(['message'=> 'Verification link sent to your email.']);
    }

    public function getReport(Request $request, $userId, $hash)
    {
        $redirectRoute = Auth::guard('web')->check() ? 'home' : 'login';

        if (! $request->hasValidSignature()) {
            $msg = Auth::guard('web')->check()
                ? 'The report link has expired. Please visit the security section to report this issue.'
                : 'The report link has expired or is invalid.';

            return redirect()->route($redirectRoute)->with('error', $msg);
        }

        $user = User::find($userId);

        if (! $user || ! hash_equals((string) $hash, SecurityAlertLink::emailHash($user))) {
            return redirect()->route($redirectRoute)->with('error', 'Invalid report link parameters.');
        }

        $alertType = (string) $request->query('type', SecurityAlert::TYPE_PASSWORD_RESET_REQUEST);

        if (! in_array($alertType, SecurityAlert::ALLOWED_TYPES, true)) {
            return redirect()->route($redirectRoute)->with('error', 'Invalid report link parameters.');
        }

        return view('frontend.auth.report', [
            'user'           => $user,
            'hash'           => $hash,
            'alertType'      => $alertType,
            'integrityToken' => SecurityAlertLink::makeToken((int) $user->id, (string) $hash, $alertType),
            'alertMeta'      => SecurityAlertLink::meta($alertType),
        ]);
    }

    public function postReport(FrontendReportRequest $request)
    {
     $user = User::find($request->integer('user_id'));

        if (! $user) { return response()->json(['message' => 'Account not found or no longer active.'], 404); }

        $alertType = (string) $request->input('alert_type');
        $hash = (string) $request->input('hash');

        if (! hash_equals(SecurityAlertLink::emailHash($user), $hash) || ! SecurityAlertLink::verifyToken((string) $request->input('integrity_token'), (int) $user->id, $hash, $alertType)) 
        {
         return response()->json(['message' => 'Unauthorized or tampered submission.'], 403);
        }

        $redirectUrl = Auth::guard('web')->check() ? route('home') : route('login');

        $alreadyReported = SecurityAlert::where('user_id', $user->id)->where('alert_type', $alertType)
        ->where('status', SecurityAlert::STATUS_PENDING)
        ->where('created_at', '>=', now()->subHours(24))
        ->exists();

        if ($alreadyReported) {
            return response()->json([
             'message' => 'Your report is already under review. Our security team will inspect it.',
            'redirect' => $redirectUrl,
            ]);
        }

        $clientInfo = ClientInfo::extract($request);
        $deviceInfo = trim(($clientInfo['browser'] ?? 'Unknown') . ' on ' . ($clientInfo['operating_system'] ?? 'Unknown'));
        $ipAddress  = ClientInfo::getRealIp($request);

        try {
            DB::transaction(function () use ($user, $alertType, $ipAddress, $deviceInfo, $request) {
                SecurityAlert::create([
                    'user_id'  => $user->id,
                    'email'=> normalize_email($user->email),
                    'alert_type' => $alertType,
                     'description'=> trim((string) $request->input('description')),
                    'ip_address'=> $ipAddress,
                    'device_info'=> $deviceInfo,
                     'status'=> SecurityAlert::STATUS_PENDING,
                ]);

                if ($alertType === SecurityAlert::TYPE_PASSWORD_RESET_REQUEST) {
                    DB::table('password_reset_tokens')
                    ->where('email', blind_hash(normalize_email($user->email)))
                    ->delete();

                    PasswordResetHistory::where('user_id', $user->id)
                    ->where('status', PasswordResetHistory::STATUS_PENDING)
                     ->update(['status' => PasswordResetHistory::STATUS_EXPIRED]);
                } 
                elseif ($alertType === SecurityAlert::TYPE_PASSWORD_RESET_SUCCESS) {
                    //  $this->signOutEverywhere($user);
                    $user->signOutEverywhere();
                    $user->save();
                }
            });

            return response()->json([ 'message' => 'Security alert reported successfully.',
             'redirect' => $redirectUrl,
            ]);
        }
        catch (\Throwable $e) {
            SmartLog::throttledError('Security Alert Submission Error: ' . $e->getMessage(), [
                 'user_id'    => $user->id,
                'alert_type' => $alertType,
            ], 60);

            return response()->json(['message' => 'Unable to submit your report right now. Please try again.'], 500);
        }
    }

    private function logoutCurrentSession(Request $request): void
    {
     Auth::guard('web')->logout();
      $request->session()->invalidate();
      $request->session()->regenerateToken();
    }
}
