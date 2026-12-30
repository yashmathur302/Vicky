<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\FrontendLoginRequest;
use App\Services\Frontend\Auth\LoginService;
use App\Services\Frontend\Auth\LoginTrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct(
        private LoginService $loginService,
        private LoginTrackingService $loginTracking,
    ) {
    }

    public function create()
    {
        // asks the browser for its full version and OS, for LoginTrackingService
        return response()->view('frontend.auth.login')
            ->header('Accept-CH', 'Sec-CH-UA-Full-Version-List, Sec-CH-UA-Platform-Version');
    }

    public function store(FrontendLoginRequest $request)
    {
        $user = $this->loginService->authenticate($request->input('login_id'), $request->input('password'));

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $this->loginTracking->record($request, $user);

        return response()->json([
            'message' => 'Authentication successful. Redirecting...',
            'redirect' => route('home'),
        ]);
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}