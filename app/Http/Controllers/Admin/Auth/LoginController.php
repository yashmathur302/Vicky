<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\LoginRequest;
use App\Services\Admin\Auth\AdminAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct(private AdminAuthService $auth)
    {
    }

    public function getLogin()
    {
        return view('admin.auth.login');
    }

    public function postLogin(LoginRequest $request)
    {
        $this->auth->login($request->login_id, $request->password, $request->boolean('remember'));
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Authentication successful. Redirecting...',
            'redirect' => route('admin.dashboard'),
        ]);
    }

    public function postLogout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.auth.login');
    }
}
