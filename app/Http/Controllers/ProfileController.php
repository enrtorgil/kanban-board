<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\Task;
use App\Models\User;
use App\Support\Demo;
use App\Support\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'canClaim' => RegisterController::open(),
            'stats' => [
                'projects' => $user->projects()->count(),
                'tasks' => Task::query()->whereIn('project_id', $user->projects()->select('projects.id'))->count(),
                'contacts' => $user->contacts()->count(),
            ],
            'sharedOwned' => $user->ownedProjects()->has('members', '>', 1)->orderBy('name')->get(),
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

    public function updatePhoto(Request $request): RedirectResponse
    {
        $user = $this->photoOwner($request);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192']]);

        if (! Photo::store($user, (string) $request->file('photo')->get())) {
            throw ValidationException::withMessages(['photo' => __('app.contacts.photo_invalid')]);
        }

        return back()->with('status', __('app.profile.photo_saved'));
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        Photo::delete($this->photoOwner($request));

        return back()->with('status', __('app.profile.photo_removed'));
    }

    /** Your own picture, a fellow member's, or anyone's for a superadmin, who sees them in the user list. */
    public function photo(Request $request, User $user): StreamedResponse
    {
        $viewer = $request->user();
        abort_unless($viewer->is($user) || $viewer->isSuperadmin() || $viewer->sharesProjectWith($user), 403);
        abort_unless($user->photo && Storage::disk('local')->exists($user->photo), 404);

        return Storage::disk('local')->response($user->photo, null, ['Cache-Control' => 'private, max-age=31536000, immutable']);
    }

    private function photoOwner(Request $request): User
    {
        $user = $request->user();
        abort_if($user->is_guest, 403);

        if (Demo::protects($user)) {
            throw ValidationException::withMessages(['photo' => __('app.demo.locked')]);
        }

        return $user;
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
