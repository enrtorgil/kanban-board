<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\Demo;
use App\Support\Members;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        abort_unless(self::open(), 404);

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(self::open(), 404);

        $validated = $request->validate(self::rules());

        $user = User::create($validated + ['locale' => app()->getLocale()]);
        $user->assignRole(self::firstAccount() ? User::ROLE_SUPERADMIN : User::ROLE_USER);

        Auth::login($user);
        $request->session()->regenerate();

        if ($project = Members::acceptFromSession($request)) {
            return redirect()->route('projects.show', $project)->with('status', __('app.members.joined', ['project' => $project->name]));
        }

        return redirect()->route('dashboard')->with('status', __('app.auth.welcome', ['name' => $user->name]));
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?User $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'.($ignore ? ','.$ignore->id : '')],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
        ];
    }

    /** Registration can be closed by the admin, except while the instance has no admin yet. The public demo only takes guests. */
    public static function open(): bool
    {
        return ! Demo::enabled() && (Setting::enabled('allow_registration') || self::firstAccount());
    }

    /** The first account of a fresh install becomes its administrator. */
    public static function firstAccount(): bool
    {
        return ! User::role(User::ROLE_SUPERADMIN)->exists();
    }
}
