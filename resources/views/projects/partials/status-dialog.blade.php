@php($ui = \App\Support\Ui::class)
<dialog id="{{ $dialogId }}" class="{{ $ui::DIALOG }}">
    <form method="POST" action="{{ $status->exists ? route('projects.statuses.update', [$project, $status]) : route('projects.statuses.store', $project) }}" class="flex flex-col gap-4 p-5">
        @csrf
        @if ($status->exists) @method('PUT') @endif
        <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ $status->exists ? __('app.statuses.edit') : __('app.statuses.add') }}</h2>

        <div>
            <label for="{{ $dialogId }}-name" class="{{ $ui::LABEL }}">{{ __('app.statuses.name') }}</label>
            <input id="{{ $dialogId }}-name" name="name" type="text" value="{{ $status->name }}" required maxlength="60" autofocus class="{{ $ui::INPUT }}">
        </div>
        <div>
            <span class="{{ $ui::LABEL }}">{{ __('app.common.color') }}</span>
            @include('partials.swatches', ['name' => 'color', 'value' => $status->color, 'id' => $dialogId.'-color'])
        </div>
        <div>
            <label for="{{ $dialogId }}-description" class="{{ $ui::LABEL }}">{{ __('app.statuses.description') }} <span class="font-normal text-neutral-400">({{ __('app.common.optional') }})</span></label>
            <input id="{{ $dialogId }}-description" name="description" type="text" value="{{ $status->description }}" maxlength="255" class="{{ $ui::INPUT }}">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}-wip" class="{{ $ui::LABEL }}">{{ __('app.statuses.wip_limit') }}</label>
                <input id="{{ $dialogId }}-wip" name="wip_limit" type="number" min="1" max="999" value="{{ $status->wip_limit }}" placeholder="{{ __('app.statuses.no_limit') }}" class="{{ $ui::INPUT }}">
            </div>
            <div class="flex flex-col justify-end pb-1.5">
                @include('partials.toggle', ['name' => 'is_done', 'id' => $dialogId.'-done', 'checked' => $status->is_done, 'label' => __('app.statuses.is_done')])
            </div>
        </div>
        <p class="{{ $ui::HINT }} -mt-2">{{ __('app.statuses.is_done_hint') }}</p>

        <div class="flex justify-end gap-2 pt-1">
            <button type="button" data-dialog-close class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
            <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
        </div>
    </form>
</dialog>
