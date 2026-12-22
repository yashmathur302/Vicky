<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\FrontendForgotPasswordRequest;
use App\Http\Requests\FrontendLoginRequest;
use App\Http\Requests\FrontendRegisterRequest;
use App\Http\Requests\FrontendReportRequest;
use App\Http\Requests\FrontendResetPasswordRequest;
use App\Mail\EmailVerifiedConfirmation;
use App\Mail\FrontendPasswordResetMail;
use App\Mail\PasswordResetSuccessMail;
use App\Mail\VerifyUserEmail;
use App\Models\LoginHistory;
use App\Models\PasswordResetHistory;
use App\Models\User;
use App\Support\ClientInfo;
use App\Support\SmartLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use App\Models\Report;
use App\Models\SecurityAlert;
use App\Support\SecurityAlertLink;
use App\Services\Auth\RegisterService;

class AuthController extends Controller
{
    private const RESET_LINK_INVALID = 'invalid';
    private const RESET_WINDOW_EXPIRED = 'window_expired';

    public function getRegister()
    {
        return view('frontend.auth.register');
    }

    public function postRegister(FrontendRegisterRequest $request, RegisterService $registerService)
    {
        try {
            $user = $registerService->register($request->validated());
        } catch (\Throwable $th) {
            SmartLog::throttledError('Frontend Registration Error: ' . $th->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to register. Please try again.'], 500);
        }

         Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $this->updateLoginTracking($request, $user);
        $this->sendVerificationEmail($user);

        return response()->json([
            'message'=> 'Registration successful! Please check your email to verify your account.',
             'redirect' => route('home'),
        ]);
    }

    public function getLogin()
    {
        return response()->view('frontend.auth.login')
            ->header(  'Accept-CH',
                'Sec-CH-UA-Full-Version-List, Sec-CH-UA-Platform-Version'
            );
    }

    public function postLogin(FrontendLoginRequest $request)
    {
       $user = $request->authenticate();
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $this->updateLoginTracking($request, $user);
        return response()->json([  'message'  => 'Authentication successful. Redirecting...',
            'redirect' => route('home'),
        ]);
    }

    public function postLogout(Request $request)
    {
     $this->logoutCurrentSession($request);
      return redirect()->route('login');
    }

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

    public function resendVerificationEmail(Request $request)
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

        RateLimiter::hit($cooldownKey, 60);

        if (! $this->sendVerificationEmail($user)) {
             RateLimiter::clear($cooldownKey);

            return response()->json(['message'  =>'Failed to send verification email. Please try again later.'], 500);
        }

        return response()->json(['message'=> 'Verification link sent to your email.']);
    }

    public function getForgotPassword()
    {
     return view('frontend.auth.forgot-password');
    }

    public function postForgotPassword(FrontendForgotPasswordRequest $request)
    {
        $request->checkRateLimit();
        $cleanEmail = $this->normalizeEmail($request->email);
        $emailHash  = blind_hash($cleanEmail);
        $user = User::where('email_hash', $emailHash) 
            ->where('user_role', 'user') 
            ->first();

        if ($user) {
            $hardLockKey = 'frontend-hard-lock|' . $user->id;
            if (Cache::has($hardLockKey)) {
                 $secondsRemaining = Cache::get($hardLockKey) - now()->timestamp;

                if ($secondsRemaining > 0) {
                    return response()->json([ 'message' => 'Your account is locked due to multiple failed logins.',
                        'locked_seconds' => $secondsRemaining,
                    ], 429);
                }

                             Cache::forget($hardLockKey);
            }

            $token          = Str::random(64);
            $tokenCreatedAt = Carbon::now();

            DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $emailHash],
             [
                'token'      => Hash::make($token),
                'created_at' => $tokenCreatedAt,
             ]
            );

            Cache::forget($this->resetClickKey($cleanEmail));

            PasswordResetHistory::where('user_id', $user->id) 
            ->where('status', PasswordResetHistory::STATUS_PENDING)
                 ->update(['status' => PasswordResetHistory::STATUS_SUPERSEDED]);

            $resetUrl = route('frontend.password.reset.index', [
                'token' => $token,
                'email'=> $cleanEmail,
            ]);

            $reportUrl = null;
            $reportUrl = SecurityAlertLink::forEmail($user, SecurityAlert::TYPE_PASSWORD_RESET_REQUEST);
            
            // try {
            //  $reportUrl = URL::temporarySignedRoute(
            //     'account.report',
            //     now()->addMinutes(5),
            //     [
            //         'user' => $user->id,
            //         'hash' => sha1($user->email),
            //     ]
            //  );
            // } 
            // catch (\Throwable $routeError) {
            //     Log::error('Report URL Generation Error: ' . $routeError->getMessage(), [ 'file' => $routeError->getFile(),
            //         'line' => $routeError->getLine(),
            //     ]);
            // }

            try {
                Mail::to($user->email)->send(
                    new FrontendPasswordResetMail($user->name, $cleanEmail, $resetUrl, $reportUrl)
                );

                PasswordResetHistory::create([
                    'user_id'    => $user->id,
                    'token_hash' =>  hash('sha256', $token),
                     'ip_address' => ClientInfo::getRealIp($request),
                    'status' => PasswordResetHistory::STATUS_PENDING,
                    'created_at' => $tokenCreatedAt,
                ]);
            } catch (\Throwable $th) {
                Log::error('Password Reset Mail Dispatch Failed: ' . $th->getMessage(), [
                    'email' => $cleanEmail,
                    'file'  => $th->getFile(),
                    'line'  => $th->getLine(),
                ]);
            }
        }

        $request->recordAttempt();

        return response()->json([
             'message'  => "If this email is correct, you'll get the reset link.",
         'redirect' => route('login'),
        ]);
    }

    public function getResetPassword(Request $request, string $token)
    {
        $email = $this->normalizeEmail($request->email);
        $error = $this->resetSessionError($email, $token, startClickWindow: true);

        if ($error === self::RESET_LINK_INVALID) {
            return redirect()->route('frontend.forgot.password.index')
             ->with('error', 'The reset link has expired or is invalid. Request a new one.');
        }

        if ($error === self::RESET_WINDOW_EXPIRED) {
         return redirect()->route('frontend.forgot.password.index')
                ->with('error', 'Your password reset session expired 60 seconds after opening the link. Please request a new one.');
        }

        return view('frontend.auth.reset-password', compact('token', 'email'));
    }

    public function postResetPassword(FrontendResetPasswordRequest $request)
    {
        $cleanEmail= $this->normalizeEmail($request->email);
        $emailHash= blind_hash($cleanEmail);
        $tokenHash = hash('sha256', $request->token);
        $error  = $this->resetSessionError($cleanEmail, $request->token);

        if ($error === self::RESET_LINK_INVALID) {
            return response()->json([ 'message'  => 'Your session has expired. Please request a new link.',
                'redirect' => route('frontend.forgot.password.index'),
            ], 
            422);
        }

        if ($error === self::RESET_WINDOW_EXPIRED) {
            return response()->json([
            'message'  => 'Your session expired because you took longer than 60 seconds to submit the new password. Please request a new link.',
             'redirect' => route('frontend.forgot.password.index'),
            ], 422);
        }

        try {
            $user = User::where('email_hash', $emailHash)->where('user_role', 'user')->first();

            if ($user && Hash::check($request->password, $user->password)) {
                return response()->json(['message' => 'Your new password cannot be the same as your current password.'], 422);
            }

            if ($request->boolean('check_only')) {
                return response()->noContent();
            }

            if ($user) {
                $user->password = Hash::make($request->password);

                if ($request->boolean('logout_all_devices')) {
                    $this->signOutEverywhere($user);
                }
                $user->save();

                PasswordResetHistory::where('user_id', $user->id) 
                ->where('token_hash', $tokenHash) 
                ->where('status', PasswordResetHistory::STATUS_PENDING)
                    ->update(['status' => PasswordResetHistory::STATUS_COMPLETED]);

                try {
                    Mail::to($user->email)->send(new PasswordResetSuccessMail($user));
                }catch (\Throwable $e) {
                  SmartLog::throttledError('Frontend Password Reset Confirmation Mail Failed: ' . $e->getMessage(), [], 60);
                }
            }

            DB::table('password_reset_tokens')->where('email', $emailHash)->delete();
            Cache::forget($this->resetClickKey($cleanEmail));

            return response()->json([
                'message'  => 'Password reset successfully! Redirecting...',
                'redirect' => route('login'),
            ]);
        } 
        catch (\Throwable $e) {
            Log::error('Frontend Password Reset Error: ' . $e->getMessage());

            return response()->json(['message' => 'Something went wrong. Please try again.'], 500);
        }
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
                    'email'=> $this->normalizeEmail($user->email),
                    'alert_type' => $alertType,
                     'description'=> trim((string) $request->input('description')),
                    'ip_address'=> $ipAddress,
                    'device_info'=> $deviceInfo,
                     'status'=> SecurityAlert::STATUS_PENDING,
                ]);

                if ($alertType === SecurityAlert::TYPE_PASSWORD_RESET_REQUEST) {
                    DB::table('password_reset_tokens')
                    ->where('email', blind_hash($this->normalizeEmail($user->email)))
                    ->delete();

                    PasswordResetHistory::where('user_id', $user->id)
                    ->where('status', PasswordResetHistory::STATUS_PENDING)
                     ->update(['status' => PasswordResetHistory::STATUS_EXPIRED]);
                } 
                elseif ($alertType === SecurityAlert::TYPE_PASSWORD_RESET_SUCCESS) {
                     $this->signOutEverywhere($user);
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

    // private function createOrRestoreUser(FrontendRegisterRequest $request): User
    // {
    //     $email     = $this->normalizeEmail($request->email);
    //     $emailHash = blind_hash($email);

    //     User::onlyTrashed() 
    //       ->where('username', $request->username)
    //         ->where('email_hash', '!=', $emailHash)
    //         ->each(function (User $previousOwner) {
    //             $previousOwner->username .= '_del_' . $previousOwner->id;
    //             $previousOwner->saveQuietly();
    //         });

    //     $user = User::onlyTrashed()->where('email_hash', $emailHash)->first();

    //     if ($user) {
    //         $user->restore();
    //         $user->email_verified_at             = null;
    //         $user->verification_reminder_sent_at = null;
    //     } else {
    //         $user = new User();
    //     }

    //     $user->name           = $request->name;
    //     $user->email          = $email;
    //     $user->email_hash     = $emailHash;
    //     $user->username       = $request->username;
    //     $user->password       = Hash::make($request->password);
    //     $user->user_role      = 'user';
    //     $user->account_status = 'active';
    //     $user->save();

    //     return $user;
    // }

    private function normalizeEmail(?string $email): string
    {
     return strtolower(trim((string) $email));
    }

    private function logoutCurrentSession(Request $request): void
    {
     Auth::guard('web')->logout();
      $request->session()->invalidate();
      $request->session()->regenerateToken();
    }

    private function signOutEverywhere(User $user): void
    {
    $user->setRememberToken(Str::random(60));

    if (session()->getHandler() instanceof DatabaseSessionHandler) {
        DB::connection(config('session.connection'))
        ->table(config('session.table', 'sessions'))
        ->where('user_id', $user->id)
        ->delete();
    }
    }

    private function updateLoginTracking(Request $request, User $user): void
    {
        try {
            $clientInfo = ClientInfo::extract($request);
            $currentIp  = ClientInfo::getRealIp($request);
            $user->ip_address=  $currentIp;
            $user->browser=  $clientInfo['browser'];
            $user->operating_system =  $clientInfo['operating_system'];
            $user->last_login  = now();
            $user->account_status= 'active';
            $user->session= $request->session()->getId();
            $user->save();

            LoginHistory::create([
                'user_id'   => $user->id,
                'ip_address'=> $currentIp,
                'browser'  =>$clientInfo['browser'],
                'operating_system' =>$clientInfo['operating_system'],
            ]);
        } catch (\Throwable $e) {
            SmartLog::throttledError('Login Tracking Failed: ' . $e->getMessage(), [], 60);
        }
    }

    private function sendVerificationEmail(User $user): bool
    {
        try {
            $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
                now()->addMinutes(1),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            Mail::to($user->email)->send(new VerifyUserEmail($user, $verificationUrl));

            return true;
        } catch (\Throwable $e) {
            SmartLog::throttledError('Verification Mail Failed to Send: ' . $e->getMessage(), [], 60);

            return false;
        }
    }

    private function resetClickKey(string $email): string
    { return 'reset-click|' . $email;}

   private function resetSessionError(string $email, string $token, bool $startClickWindow = false): ?string
    {
        $emailHash   = blind_hash($email);
        $tokenHash   = hash('sha256', $token);
        $resetRecord = DB::table('password_reset_tokens')->where('email', $emailHash)->first();
        $isTokenValid = $resetRecord && Hash::check($token, $resetRecord->token);
        $isExpired    = $isTokenValid
            && Carbon::parse($resetRecord->created_at) ->addSeconds(PasswordResetHistory::LINK_EXPIRY_SECONDS)
                ->isPast();

        if (! $isTokenValid || $isExpired) {
            if ($isExpired) {
                $this->expireResetToken($emailHash, $tokenHash);
            }

            return self::RESET_LINK_INVALID;
        }

        $clickKey = $this->resetClickKey($email);
        if (Cache::has($clickKey)) {
            if (now()->timestamp - Cache::get($clickKey) > 60) {
            $this->expireResetToken($emailHash, $tokenHash, $clickKey);
            return self::RESET_WINDOW_EXPIRED;
            }
        }elseif ($startClickWindow) {
            Cache::put($clickKey, now()->timestamp, 900);
        }

        return null;
    }

    private function expireResetToken(string $emailHash, string $tokenHash, ?string $clickKey = null): void
    {
        DB::table('password_reset_tokens')->where('email', $emailHash)->delete();

        if ($clickKey !== null) {
         Cache::forget($clickKey);
        }

        PasswordResetHistory::where('token_hash', $tokenHash) 
        ->where('status', PasswordResetHistory::STATUS_PENDING)
            ->update(['status' => PasswordResetHistory::STATUS_EXPIRED]);
    }
}
