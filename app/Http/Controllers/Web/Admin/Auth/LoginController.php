<?php

namespace App\Http\Controllers\Web\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use App\Services\TwoFactorAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly TwoFactorAuthService $twoFactor
    ) {
    }

    /**
     * Show the shared admin and company login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('company')->check()) {
            return redirect()->route('company.dashboard');
        }

        if (Auth::check() && Auth::user()->isAdministrator()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    /**
     * Authenticate company accounts first, then administrator accounts.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $companyGuard = Auth::guard('company');

        if ($companyGuard->attempt($credentials, $request->boolean('remember'))) {
            $company = $companyGuard->user();

            if (! $company->isActive()) {
                $companyGuard->logout();

                return back()->withErrors([
                    'email' => __('auth.inactive'),
                ])->onlyInput('email');
            }

            $company->forceFill(['last_login_at' => now()])->save();
            $request->session()->regenerate();

            return redirect()->route('company.dashboard');
        }

        $user = $this->authService->attemptLogin($credentials);

        if (! $user) {
            return back()->withErrors([
                'email' => __('auth.failed'),
            ])->onlyInput('email');
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'email' => __('auth.inactive'),
            ])->onlyInput('email');
        }

        if (! $user->isAdministrator()) {
            return back()->withErrors([
                'email' => __('auth.unauthorized'),
            ])->onlyInput('email');
        }

        // 2FA gate — hold the login until the TOTP code is verified.
        if ($this->twoFactor->isEnabledFor($user)) {
            $request->session()->put([
                '2fa.user_id'   => $user->id,
                '2fa.remember'  => $request->boolean('remember'),
                '2fa.intended'  => redirect()->intended(route('admin.dashboard'))->getTargetUrl(),
            ]);

            return redirect()->route('admin.2fa.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $this->authService->recordLogin($user);

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Log the admin out and invalidate the session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
