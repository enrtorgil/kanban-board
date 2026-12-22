@php($ui = \App\Support\Ui::class)
<div>
    <label for="name" class="{{ $ui::LABEL }}">{{ __('app.auth.name') }}</label>
    <input id="name" name="name" type="text" value="{{ old('name', $name ?? null) }}" required maxlength="120" autocomplete="name" class="{{ $ui::INPUT }} py-2.5">
</div>
<div>
    <label for="email" class="{{ $ui::LABEL }}">{{ __('app.auth.email') }}</label>
    <input id="email" name="email" type="email" value="{{ old('email', $email ?? null) }}" required maxlength="255" autocomplete="email" class="{{ $ui::INPUT }} py-2.5">
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="password" class="{{ $ui::LABEL }}">{{ __('app.auth.password') }}</label>
        <div class="relative">
            <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $ui::INPUT }} py-2.5 pr-11">
            @include('partials.eye-toggle')
        </div>
    </div>
    <div>
        <label for="password_confirmation" class="{{ $ui::LABEL }}">{{ __('app.auth.password_confirmation') }}</label>
        <div class="relative">
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $ui::INPUT }} py-2.5 pr-11">
            @include('partials.eye-toggle')
        </div>
    </div>
</div>
<p class="-mt-2 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.auth.password_rules') }}</p>
