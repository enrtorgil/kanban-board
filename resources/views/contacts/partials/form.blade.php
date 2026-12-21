@php($ui = \App\Support\Ui::class)
<div class="grid gap-5 sm:grid-cols-2">
    <div class="flex items-center gap-4 sm:col-span-2" data-photo-field>
        <span data-photo-preview class="relative">
            @include('partials.avatar', ['name' => $contact->name ?: '?', 'color' => old('color', $contact->color), 'photo' => $contact->photoUrl(), 'guest' => false, 'title' => null, 'class' => 'size-16', 'text' => 'text-xl'])
        </span>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <label class="{{ $ui::BTN_SECONDARY }} cursor-pointer focus-within:ring-2 focus-within:ring-brand-500">
                    @include('partials.icon', ['name' => 'upload'])
                    {{ $contact->photo ? __('app.contacts.photo_change') : __('app.contacts.photo_upload') }}
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-photo-input class="sr-only">
                </label>
                @if ($contact->photo)
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-neutral-600 dark:text-neutral-300">
                        <input type="checkbox" name="remove_photo" value="1" class="size-4 rounded accent-brand-600">
                        {{ __('app.contacts.photo_remove') }}
                    </label>
                @endif
            </div>
            <p class="{{ $ui::HINT }}">{{ __('app.contacts.photo_hint') }}</p>
            @error('photo')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <div class="sm:col-span-2">
        <label for="name" class="{{ $ui::LABEL }}">{{ __('app.contacts.name') }}</label>
        <input id="name" name="name" type="text" value="{{ old('name', $contact->name) }}" required maxlength="120" autofocus class="{{ $ui::INPUT }}">
    </div>
    <div>
        <label for="email" class="{{ $ui::LABEL }}">{{ __('app.contacts.email') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
        <input id="email" name="email" type="email" value="{{ old('email', $contact->email) }}" maxlength="255" class="{{ $ui::INPUT }}">
    </div>
    <div>
        <label for="phone" class="{{ $ui::LABEL }}">{{ __('app.contacts.phone') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $contact->phone) }}" maxlength="40" class="{{ $ui::INPUT }}">
    </div>
    <div class="sm:col-span-2">
        <label for="role" class="{{ $ui::LABEL }}">{{ __('app.contacts.role') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
        <input id="role" name="role" type="text" value="{{ old('role', $contact->role) }}" maxlength="120" placeholder="{{ __('app.contacts.role_placeholder') }}" class="{{ $ui::INPUT }}">
    </div>
    <div class="sm:col-span-2">
        <span class="{{ $ui::LABEL }}">{{ __('app.common.color') }}</span>
        @include('partials.swatches', ['name' => 'color', 'value' => old('color', $contact->color)])
    </div>
    <div class="sm:col-span-2">
        <label for="notes" class="{{ $ui::LABEL }}">{{ __('app.contacts.notes') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
        <textarea id="notes" name="notes" rows="3" maxlength="5000" data-autosize class="{{ $ui::INPUT }}">{{ old('notes', $contact->notes) }}</textarea>
    </div>
</div>
