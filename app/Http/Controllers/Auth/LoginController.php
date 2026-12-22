<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Impersonation;
use App\Support\Members;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $throttleKey = mb_strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        if (! Auth::attempt($credentials + ['is_guest' => false], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($throttleKey);

        if (! $request->user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages(['email' => __('auth.inactive')]);
        }

        $request->session()->regenerate();

        if ($project = Members::acceptFromSession($request)) {
            return redirect()->route('projects.show', $project)->with('status', __('app.members.joined', ['project' => $project->name]));
        }

        return redirect()->intended(route('dashboard'));
    }

    /** A guest's workspace is temporary: signing out deletes it. While impersonating, it returns to the superadmin. */
    public function logout(Request $request): RedirectResponse
    {
        if (Impersonation::active()) {
            Impersonation::stop();

            return redirect()->route('admin.users.index')->with('status', __('app.impersonation.stopped'));
        }

        $user = $request->user();

        Auth::logout();

        if ($user?->is_guest) {
            $user->delete();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
