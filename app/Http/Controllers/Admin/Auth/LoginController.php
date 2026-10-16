<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Authenticates the single hardcoded administrator account.
 *
 * Security measures implemented here:
 * - CSRF protection: automatic via the "web" middleware group + @csrf.
 * - Brute-force protection: per (username + IP) lockout via RateLimiter.
 * - Session fixation protection: session ID is regenerated on login.
 * - Optional remember-me: HttpOnly, SameSite=Lax cookie for 30 days.
 *   Secure when the session cookie is Secure (production).
 * - Input handling: validated + type-cast; Blade auto-escapes on output.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:190'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $credentials = [
            'username' => $validated['username'],
            'password' => $validated['password'],
        ];
        $remember = $request->boolean('remember');

        $throttleKey = $this->throttleKey($request);
        $maxAttempts = (int) config('admin.max_login_attempts', 5);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::guard('web')->attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, (int) config('admin.lockout_seconds', 60));

            throw ValidationException::withMessages([
                'username' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // Prevent session fixation by issuing a brand new session ID now
        // that the user's privilege level has changed.
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Fully destroy the session rather than just logging out the guard,
        // so nothing about the authenticated session can be replayed.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function throttleKey(Request $request): string
    {
        return Str::lower((string) $request->input('username')).'|'.$request->ip();
    }
}
