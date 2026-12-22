<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        abort_unless(Impersonation::allows($request->user(), $user), 403);

        Impersonation::start($request->user(), $user);

        return redirect()->route('dashboard')->with('status', __('app.impersonation.started', ['name' => $user->name]));
    }

    public function stop(): RedirectResponse
    {
        if (Impersonation::stop() === null) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('admin.users.index')->with('status', __('app.impersonation.stopped'));
    }
}
