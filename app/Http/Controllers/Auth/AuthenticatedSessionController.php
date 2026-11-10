<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /** Number of failed attempts before an account is locked. */
    private const MAX_ATTEMPTS  = 5;
    private const LOCK_MINUTES  = 15;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // A locked account is refused before the password is even checked, so
        // that repeated guessing cannot be used to test passwords quickly.
        if ($user && $user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => __('auth.locked', [
                    'minutes' => (int) ceil(now()->diffInMinutes($user->locked_until)),
                ]),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->recordFailure($user);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function recordFailure(?User $user): void
    {
        if (! $user) {
            return;
        }

        $attempts = $user->failed_attempts + 1;

        $user->forceFill([
            'failed_attempts' => $attempts >= self::MAX_ATTEMPTS ? 0 : $attempts,
            'locked_until'    => $attempts >= self::MAX_ATTEMPTS
                ? now()->addMinutes(self::LOCK_MINUTES)
                : $user->locked_until,
        ])->save();
    }
}
