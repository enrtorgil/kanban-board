@php
    $ui = \App\Support\Ui::class;
    $me = auth()->user();
@endphp
<section id="members" class="{{ $ui::CARD }} scroll-mt-6 sm:p-6">
    <div class="flex items-start gap-3">
        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-500/10 text-brand-600 dark:text-brand-400">@include('partials.icon', ['name' => 'users'])</span>
        <div class="min-w-0">
            <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ __('app.members.title') }}</h2>
            <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.members.hint') }}</p>
        </div>
    </div>

    @if ($me->is_guest)
        <p class="mt-4 flex gap-2 rounded-lg bg-amber-500/10 px-3 py-2.5 text-sm text-amber-800 dark:text-amber-200">
            @include('partials.icon', ['name' => 'info', 'class' => 'mt-0.5 size-4 shrink-0'])
            {{ __('app.members.guest_hint') }}@if (\App\Http\Controllers\Auth\RegisterController::open()) {{ __('app.members.guest_hint_claim') }}@endif
        </p>
    @else
        <form method="POST" action="{{ route('projects.members.store', $project) }}" class="mt-4 grid grid-cols-[minmax(0,1fr)_auto] gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
            @csrf
            <label for="member-email" class="sr-only">{{ __('app.auth.email') }}</label>
            <input id="member-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off"
                   placeholder="{{ __('app.members.email_placeholder') }}" class="{{ $ui::INPUT }} col-span-2 sm:col-span-1">
            <label for="member-role" class="sr-only">{{ __('app.members.role') }}</label>
            <select id="member-role" name="role" class="{{ $ui::INPUT }}">
                @foreach (\App\Enums\ProjectRole::assignable() as $role)
                    <option value="{{ $role->value }}" @selected(old('role', 'editor') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="{{ $ui::BTN_PRIMARY }}">
                @include('partials.icon', ['name' => 'mail'])
                {{ __('app.members.invite') }}
            </button>
        </form>
    @endif

    <ul class="mt-4 divide-y divide-neutral-100 dark:divide-white/5">
        @foreach ($project->members as $member)
            @php
                $role = \App\Enums\ProjectRole::from($member->pivot->role);
            @endphp
            <li class="flex flex-wrap items-center gap-3 py-2.5">
                @include('partials.avatar', ['name' => $member->name, 'photo' => $member->photoUrl(), 'guest' => $member->is_guest, 'class' => 'size-9'])
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-neutral-900 dark:text-white">
                        {{ $member->name }}
                        @if ($member->is($me))<span class="font-normal text-neutral-500 dark:text-neutral-400">({{ __('app.members.you') }})</span>@endif
                    </p>
                    <p class="truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $member->is_guest ? __('app.guest.name') : $member->email }}</p>
                </div>
                @if ($role === \App\Enums\ProjectRole::Owner)
                    <span class="rounded-full bg-brand-500/10 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:text-brand-300">{{ $role->label() }}</span>
                @else
                    <form method="POST" action="{{ route('projects.members.update', [$project, $member]) }}" class="w-28">
                        @csrf
                        @method('PATCH')
                        <label for="role-{{ $member->id }}" class="sr-only">{{ __('app.members.role') }}</label>
                        <select id="role-{{ $member->id }}" name="role" data-autosubmit class="{{ $ui::INPUT }} py-1.5">
                            @foreach (\App\Enums\ProjectRole::assignable() as $option)
                                <option value="{{ $option->value }}" @selected($role === $option)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </form>
                    @unless ($member->is_guest)
                        <form method="POST" action="{{ route('projects.members.transfer', [$project, $member]) }}"
                              data-confirm="{{ __('app.members.transfer_confirm', ['project' => $project->name, 'name' => $member->name]) }}" data-confirm-ok="{{ __('app.members.transfer') }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="{{ $ui::BTN_GHOST }} hover:text-amber-600 dark:hover:text-amber-400" title="{{ __('app.members.transfer') }}" aria-label="{{ __('app.members.transfer') }}">
                                @include('partials.icon', ['name' => 'star'])
                            </button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}"
                          data-confirm="{{ __('app.members.remove_confirm', ['name' => $member->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.members.remove') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="{{ $ui::BTN_GHOST }} hover:text-red-600 dark:hover:text-red-400" title="{{ __('app.members.remove') }}" aria-label="{{ __('app.members.remove') }}">
                            @include('partials.icon', ['name' => 'x'])
                        </button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($project->invitations->isNotEmpty())
        <div class="mt-4 border-t border-neutral-100 pt-4 dark:border-white/5">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">{{ __('app.members.pending') }}</h3>
            <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.members.pending_hint') }}</p>
            <ul class="mt-2 space-y-1">
                @foreach ($project->invitations as $invitation)
                    <li class="flex flex-wrap items-center gap-2 py-1.5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full border border-dashed border-neutral-300 text-neutral-400 dark:border-white/15">@include('partials.icon', ['name' => 'mail'])</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm text-neutral-800 dark:text-neutral-200">{{ $invitation->email }}</p>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $invitation->role->label() }}</p>
                        </div>
                        <button type="button" data-copy="{{ $invitation->url() }}" data-copied-text="{{ __('app.members.link_copied') }}" class="{{ $ui::BTN_GHOST }}" title="{{ __('app.members.copy_link') }}" aria-label="{{ __('app.members.copy_link') }}">
                            @include('partials.icon', ['name' => 'link'])
                        </button>
                        <form method="POST" action="{{ route('projects.invitations.destroy', [$project, $invitation]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="{{ $ui::BTN_GHOST }} hover:text-red-600 dark:hover:text-red-400" title="{{ __('app.members.cancel') }}" aria-label="{{ __('app.members.cancel') }}">
                                @include('partials.icon', ['name' => 'x'])
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
