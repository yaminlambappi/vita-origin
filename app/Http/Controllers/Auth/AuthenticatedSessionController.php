<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $this->startSession(auth()->user());

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Log in as any active user by `userid` without a password. Local environment only.
     */
    public function fakeLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $user = User::query()
            ->where('userid', $request->userid)
            ->where('is_active', 1)
            ->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();

        $this->startSession($user);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function startSession(User $user): void
    {
        $roles = $user->roles;

        if ($roles->isNotEmpty()) {
            $primary_role = $roles->firstWhere('pivot.is_primary', 1) ?? $roles->first();
            session([
                'roles' => $roles,
                'role' => $primary_role,
                'role_id' => $primary_role->id,
            ]);
        }

        $user->last_login = now();
        $user->save();
    }
}
