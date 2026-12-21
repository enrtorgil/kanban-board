<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'canClaim' => RegisterController::open(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->is_guest, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'max:255', 'confirmed', Password::defaults()],
            'current_password' => [
                Rule::requiredIf(fn () => filled($request->input('password')) || $request->input('email') !== $user->email),
                'nullable', 'current_password',
            ],
        ]);

        if (Demo::protects($user) && ($validated['email'] !== $user->email || filled($validated['password'] ?? null))) {
            throw ValidationException::withMessages(['email' => __('app.demo.locked')]);
        }

        $user->fill(['name' => $validated['name'], 'email' => $validated['email']]);

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->save();

        return redirect()->route('profile.edit')->with('status', __('app.profile.saved'));
    }

    /** Turns a guest session into a regular account, keeping its projects. */
    public function claim(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->is_guest && RegisterController::open(), 403);

        $validated = $request->validate(RegisterController::rules());

        $user->fill($validated);
        $user->forceFill(['is_guest' => false])->save();

        if (RegisterController::firstAccount()) {
            $user->syncRoles([User::ROLE_SUPERADMIN]);
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', __('app.guest.claimed'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->is_guest, 403);

        $request->validate(['current_password' => ['required', 'current_password']]);

        if (Demo::protects($user)) {
            throw ValidationException::withMessages(['current_password' => __('app.demo.locked')]);
        }

        $otherAdmins = User::role(User::ROLE_SUPERADMIN)->whereKeyNot($user->id)->where('is_active', true)->exists();
        if ($user->isSuperadmin() && ! $otherAdmins) {
            throw ValidationException::withMessages(['current_password' => __('app.profile.last_admin')]);
        }

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('app.profile.deleted'));
    }
}
