<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\Guests;
use App\Support\SampleProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuestController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(Setting::enabled('allow_guests'), 404);

        Guests::prune();

        $user = new User([
            'name' => __('app.guest.name'),
            'locale' => app()->getLocale(),
        ]);
        $user->forceFill(['is_guest' => true, 'last_seen_at' => now()])->save();
        $user->assignRole(User::ROLE_USER);

        Auth::login($user);
        $request->session()->regenerate();

        SampleProject::createAll($user);

        return redirect()->route('dashboard');
    }
}
