<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\RegisterController;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Members;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The link in an invitation email: joins the signed-in account, or waits for a sign in or a new account. */
class InvitationController extends Controller
{
    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $invitation = Invitation::query()->valid()->with('project.user')->where('token', $token)->firstOrFail();
        $user = $request->user();

        if ($user?->is_guest) {
            return redirect()->route('dashboard')->with('error', __('app.members.guest_cannot_join'));
        }

        if ($user) {
            $project = Members::accept($invitation, $user);

            return redirect()->route('projects.show', $project)->with('status', __('app.members.joined', ['project' => $project->name]));
        }

        $request->session()->put(Members::SESSION_KEY, $token);
        $message = __('app.members.sign_in_to_join', ['project' => $invitation->project->name]);
        $hasAccount = User::query()->where('email', $invitation->email)->exists();

        return ! $hasAccount && RegisterController::open()
            ? redirect()->route('register', ['email' => $invitation->email])->with('status', $message)
            : redirect()->route('login')->with('status', $message);
    }
}
