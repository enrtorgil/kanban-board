<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Demo;
use App\Support\Guests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->with('roles')
                ->where('is_guest', false)
                ->withCount('ownedProjects as projects_count')
                ->orderBy('name')
                ->get(),
            'guests' => User::query()->where('is_guest', true)->count(),
        ]);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->guardSelf($request, $user);

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return back()->with('status', __($user->is_active ? 'app.users.enabled' : 'app.users.disabled', ['name' => $user->name]));
    }

    public function toggleRole(Request $request, User $user): RedirectResponse
    {
        $this->guardSelf($request, $user);

        $user->syncRoles([$user->isSuperadmin() ? User::ROLE_USER : User::ROLE_SUPERADMIN]);

        return back()->with('status', __('app.users.role_changed', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardSelf($request, $user);

        $user->delete();

        return back()->with('status', __('app.users.deleted', ['name' => $user->name]));
    }

    public function purgeGuests(): RedirectResponse
    {
        $count = Guests::prune();

        return back()->with('status', trans_choice('app.users.guests_purged', $count, ['count' => $count]));
    }

    private function guardSelf(Request $request, User $user): void
    {
        abort_if($user->is($request->user()) || $user->is_guest, 403);

        if (Demo::protects($user)) {
            throw ValidationException::withMessages(['user' => __('app.demo.locked')]);
        }
    }
}
