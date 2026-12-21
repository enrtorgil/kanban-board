@php($ui = \App\Support\Ui::class)
<dialog id="{{ $dialogId }}" class="{{ $ui::DIALOG }} max-w-md">
    <form method="POST" action="{{ $label->exists ? route('projects.labels.update', [$project, $label]) : route('projects.labels.store', $project) }}" class="flex flex-col gap-4 p-5">
        @csrf
        @if ($label->exists) @method('PUT') @endif
        <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ $label->exists ? __('app.labels.edit') : __('app.labels.add') }}</h2>

        <div>
            <label for="{{ $dialogId }}-name" class="{{ $ui::LABEL }}">{{ __('app.labels.name') }}</label>
            <input id="{{ $dialogId }}-name" name="name" type="text" value="{{ $label->name }}" required maxlength="40" autofocus class="{{ $ui::INPUT }}">
        </div>
        <div>
            <span class="{{ $ui::LABEL }}">{{ __('app.common.color') }}</span>
            @include('partials.swatches', ['name' => 'color', 'value' => $label->color, 'id' => $dialogId.'-color'])
        </div>

        <div class="flex items-center justify-between gap-2 pt-1">
            @if ($label->exists)
                <button type="submit" form="{{ $dialogId }}-delete" class="{{ $ui::BTN_GHOST }} text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-500/10">
                    @include('partials.icon', ['name' => 'trash'])
                    {{ __('app.common.delete') }}
                </button>
            @else
                <span></span>
            @endif
            <div class="flex gap-2">
                <button type="button" data-dialog-close class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
                <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.common.save') }}</button>
            </div>
        </div>
    </form>
    @if ($label->exists)
        <form id="{{ $dialogId }}-delete" method="POST" action="{{ route('projects.labels.destroy', [$project, $label]) }}"
              data-confirm="{{ __('app.labels.delete_confirm', ['name' => $label->name]) }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.common.delete') }}">
            @csrf
            @method('DELETE')
        </form>
    @endif
</dialog>
