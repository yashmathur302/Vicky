<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\FrontendRegisterRequest;
use App\Services\Frontend\Auth\LoginTrackingService;
use App\Services\Frontend\Auth\RegisterService;
use App\Services\EmailService;
use App\Support\SmartLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function __construct(private RegisterService $registerService, private LoginTrackingService $loginTracking,private EmailService $emailService, ) 
    {
    }

    public function create()
    {
        return view('frontend.auth.register');
    }

    public function store(FrontendRegisterRequest $request)
    {
        try {
            $user = $this->registerService->register($request->validated());
        } catch (ValidationException $e) {
            throw $e; // username or email just taken
        } catch (\Throwable $th) {
            SmartLog::throttledError('Frontend Registration Error: ' . $th->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to register. Please try again.'], 500);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $this->loginTracking->record($request, $user);
        $mailSent = $this->emailService->sendVerificationEmail($user);
        // $this->emailService->sendVerificationEmail($user);

        return response()->json([
            'message' => $mailSent ? 'Registration successful! Please check your email to verify your account.' : 'Registration successful, but the email could not be sent. Please resend it from your account.',
            'redirect' => route('home'),
        ]);
    }
}