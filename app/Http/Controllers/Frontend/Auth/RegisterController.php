<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\FrontendRegisterRequest;
use App\Services\Frontend\Auth\LoginTrackingService;
use App\Services\Frontend\Auth\RegisterService;
use App\Services\EmailService;
use App\Support\SmartLog;
use Illuminate\Support\Facades\Auth;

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
        } catch (\Throwable $th) {
            SmartLog::throttledError('Frontend Registration Error: ' . $th->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to register. Please try again.'], 500);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $this->loginTracking->record($request, $user);
        $this->emailService->sendVerificationEmail($user);

        return response()->json([
            'message' => 'Registration successful! Please check your email to verify your account.',
            'redirect' => route('home'),
        ]);
    }
}