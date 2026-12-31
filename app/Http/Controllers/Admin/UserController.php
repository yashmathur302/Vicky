<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\User\StoreUserRequest;
use App\Http\Requests\Admin\User\UpdateUserRequest;
use App\Models\PasswordResetHistory;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\Admin\UserService;
use App\Services\Frontend\Auth\RegisterService;
use App\Support\SmartLog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(
        private UserRepository $users,
        private UserService $userService,
    ) {
    }

    public function index(Request $request)
    {
        User::syncInactiveStatuses(true);

        $users = $this->users->list($request->search_name);

        return view('admin.users.list', compact('users'));
    }

    public function banned(Request $request)
    {
        $users = $this->users->list($request->search_name, bannedOnly: true);

        return view('admin.users.banned_user', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    // Same create-or-restore steps as frontend sign-up
    public function store(StoreUserRequest $request, RegisterService $registerService)
    {
        // A deleted account that was banned comes back only after the admin confirms
        if (! $request->boolean('confirm_banned') && $this->users->findDeletedByEmail($request->email)?->is_banned) {
            return response()->json(['message' => 'This email belongs to a deleted account that was banned.'], 409);
        }

        try {
            $user = $registerService->register($request->validated());
        } catch (ValidationException $e) {
            throw $e; // username or email just taken
        } catch (\Throwable $th) {
            SmartLog::throttledError('User Creation Error: ' . $th->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to create user. Please try again.'], 500);
        }

        $this->userService->sendVerificationEmail($user);
        session()->flash('success', 'User created successfully.');

        return response()->json(['message' => 'User created successfully.', 'status' => 'success']);
    }

    public function edit($id)
    {
        User::syncInactiveStatuses();
        PasswordResetHistory::syncExpiredStatuses(true);

        $user = $this->users->findManageable((int) $id);
        $user->loadCount('posts');
        $loginHistories = $this->users->loginHistory($user->id);

        return view('admin.users.update', compact('user', 'loginHistories'));
    }

    public function update(UpdateUserRequest $request, $id)
    {
        // Admin accounts can't be managed from this module
        $user = $this->users->findManageable((int) $id);

        try {
            $this->userService->update($user, array_merge($request->validated(), $request->flags()));
        } catch (ValidationException $e) {
            throw $e; // username or email just taken
        } catch (\Throwable $th) {
            SmartLog::throttledError('User Update Error: ' . $th->getMessage(), [], 60);

            return response()->json(['message' => 'Failed to process your request. Please try again later.'], 500);
        }

        session()->flash('success', 'User updated successfully.');

        return response()->json([
            'message' => 'Data updated successfully.',
            'redirect' => route('admin.users.list'),
        ]);
    }

    public function destroy($id)
    {
        $user = User::with('userInfo')->find($id);

        if (! $user) {
            return redirect()->back()->with('error', 'Failed to delete user. Please try again.');
        }

        if ($user->isAdmin()) {
            return redirect()->back()->with('error', 'Admin account cannot be deleted from here.');
        }

        try {
            $this->userService->delete($user);
        } catch (\Throwable $e) {
            SmartLog::throttledError('User Deletion Failed: ' . $e->getMessage(), [], 60);

            return redirect()->back()->with('error', 'Failed to delete user. Please try again.');
        }

        return redirect()->back()->with('success', 'User and all associated data deleted successfully.');
    }
}
