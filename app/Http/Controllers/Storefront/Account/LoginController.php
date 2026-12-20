<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CustomerLoginRequest;
use App\Models\Customer;
use App\Services\CustomerMailer;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Passwordless sign-in for customers: a single-use link is emailed to the
 * address used at purchase.
 */
class LoginController extends Controller
{
    public function show()
    {
        return view('storefront.account.login', ['seo' => Seo::make('Your library')->noindex()]);
    }

    public function send(CustomerLoginRequest $request, CustomerMailer $mailer): RedirectResponse
    {
        $data = $request->validated();

        $customer = Customer::where('email', Customer::normalizeEmail($data['email']))->first();

        if ($customer && ! $customer->isBlocked() && $customer->orders()->exists()) {
            $mailer->sendLoginLink($customer);
        }

        // Identical response either way, so the form can't reveal who has purchased.
        return redirect()->route('storefront.account.login')->with('status', 'If that email address has purchases with us, a sign-in link is on its way. It expires in ' . CustomerMailer::LOGIN_LINK_MINUTES . ' minutes.');
    }

    /**
     * Show a confirmation button instead of signing in on GET, so email link
     * scanners that prefetch URLs cannot consume the one-time token.
     */
    public function confirm(Customer $customer, string $token)
    {
        return view('storefront.account.confirm', [
            'customer' => $customer,
            'token' => $token,
            'valid' => ! $customer->isBlocked() && $customer->login_token_expires_at?->isFuture(),
            'seo' => Seo::make('Sign in')->noindex(),
        ]);
    }

    public function authenticate(Request $request, Customer $customer, string $token): RedirectResponse
    {
        if ($customer->isBlocked() || ! $customer->consumeLoginToken($token)) {
            return redirect()->route('storefront.account.login')->withErrors(['email' => 'That sign-in link is invalid or has expired. Request a new one below.']);
        }

        Auth::guard('customer')->login($customer, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('storefront.account.library'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('storefront.home');
    }
}
