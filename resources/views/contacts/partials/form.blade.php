@php($ui = \App\Support\Ui::class)
<div class="grid gap-5 sm:grid-cols-2">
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
