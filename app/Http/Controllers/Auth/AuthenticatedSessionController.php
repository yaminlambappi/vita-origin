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
        $guestCart = session('vita_cart', []);

        $request->authenticate();

        $request->session()->regenerate();

        $user = auth()->user();
        $this->startSession($user);

        if (\Illuminate\Support\Facades\Schema::hasTable('business_configurations')) {
            $savedCart = \App\Models\BusinessConfiguration::getValue('cart_user_' . $user->id, []);
            $mergedCart = is_array($savedCart) ? $savedCart : [];
            foreach ($guestCart as $k => $v) {
                if (isset($mergedCart[$k])) {
                    $mergedCart[$k]['pack_qty'] = (int) ($mergedCart[$k]['pack_qty'] ?? 0) + (int) ($v['pack_qty'] ?? 0);
                    $mergedCart[$k]['base_qty'] = (int) ($mergedCart[$k]['base_qty'] ?? 0) + (int) ($v['base_qty'] ?? 0);
                } else {
                    $mergedCart[$k] = $v;
                }
            }
            if (! empty($mergedCart)) {
                session(['vita_cart' => $mergedCart]);
                \App\Models\BusinessConfiguration::setValue('user_carts', 'cart_user_' . $user->id, $mergedCart, $user->id);
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('partners')) {
            $partner = \App\Models\Partner::query()->where('user_id', $user->id)->where('is_active', true)->first();
            if ($partner && in_array($partner->partner_type, ['dealer', 'distributor'], true) && $partner->is_approved) {
                return redirect()->intended(route('storefront.dealer.dashboard', absolute: false));
            }
            if ($partner && $partner->partner_type === 'customer') {
                return redirect()->intended(route('storefront.account.index', absolute: false));
            }
        }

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
