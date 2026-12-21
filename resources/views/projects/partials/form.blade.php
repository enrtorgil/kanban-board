@php($ui = \App\Support\Ui::class)
<div class="grid gap-5 sm:grid-cols-[1fr_10rem]">
    <div>
        <label for="name" class="{{ $ui::LABEL }}">{{ __('app.projects.name') }}</label>
        <input id="name" name="name" type="text" value="{{ old('name', $project->name) }}" required maxlength="120" autofocus
               @unless ($project->exists) data-key-source="key" @endunless class="{{ $ui::INPUT }}">
    </div>
    <div>
        <label for="key" class="{{ $ui::LABEL }}">{{ __('app.projects.key') }}</label>
        <input id="key" name="key" type="text" value="{{ old('key', $project->key) }}" required maxlength="10" pattern="[A-Za-z][A-Za-z0-9]{1,9}"
               autocomplete="off" class="{{ $ui::INPUT }} font-mono uppercase tracking-wider">
    </div>
</div>
<p class="{{ $ui::HINT }} -mt-3">{{ __('app.projects.key_hint') }}</p>

<div>
    <label for="description" class="{{ $ui::LABEL }}">{{ __('app.projects.description') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
    <textarea id="description" name="description" rows="3" maxlength="10000" data-autosize class="{{ $ui::INPUT }}">{{ old('description', $project->description) }}</textarea>
</div>

<div>
    <span class="{{ $ui::LABEL }}">{{ __('app.common.color') }}</span>
    @include('partials.swatches', ['name' => 'color', 'value' => old('color', $project->color)])
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="starts_on" class="{{ $ui::LABEL }}">{{ __('app.projects.starts_on') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
        <input id="starts_on" name="starts_on" type="date" value="{{ old('starts_on', $project->starts_on?->format('Y-m-d')) }}" class="{{ $ui::INPUT }}">
    </div>
    <div>
        <label for="ends_on" class="{{ $ui::LABEL }}">{{ __('app.projects.ends_on') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
        <input id="ends_on" name="ends_on" type="date" value="{{ old('ends_on', $project->ends_on?->format('Y-m-d')) }}" class="{{ $ui::INPUT }}">
    </div>
</div>
