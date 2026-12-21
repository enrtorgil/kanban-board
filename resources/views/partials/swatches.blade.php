{{-- Color picker. Params: name, value, id --}}
<div data-swatches class="flex flex-wrap items-center gap-2">
    @foreach (\App\Support\Colors::SWATCHES as $swatch)
        <button type="button" data-swatch="{{ $swatch }}" aria-label="{{ $swatch }}"
                class="swatch size-7 rounded-full ring-offset-2 ring-offset-white transition hover:scale-110 dark:ring-offset-neutral-900"
                style="background-color: {{ $swatch }}"></button>
    @endforeach
    <label class="relative ml-1 inline-flex size-7 cursor-pointer items-center justify-center overflow-hidden rounded-full ring-1 ring-inset ring-neutral-300 dark:ring-white/15" title="{{ __('app.common.custom_color') }}">
        <span class="swatch-custom absolute inset-0"></span>
        <input type="color" name="{{ $name ?? 'color' }}" id="{{ $id ?? ($name ?? 'color') }}" value="{{ \App\Support\Colors::sanitize($value ?? null) }}" class="absolute inset-0 size-full cursor-pointer opacity-0">
    </label>
</div>
