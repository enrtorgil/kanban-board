@php
    $ui = \App\Support\Ui::class;
    $reopen = $errors->any() && old('_form') === 'task-create';
@endphp
<dialog id="task-create" class="{{ $ui::DIALOG }} max-w-2xl" @if ($reopen) data-open-on-load @endif>
    <form method="POST" action="{{ route('projects.tasks.store', $project) }}" class="flex flex-col">
        @csrf
        <input type="hidden" name="_form" value="task-create">
        <div class="flex items-center justify-between gap-4 border-b border-neutral-100 px-5 py-4 dark:border-white/5">
            <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.tasks.create') }}</h2>
            <button type="button" data-dialog-close class="rounded-md p-1 text-neutral-500 hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-white/5" aria-label="{{ __('app.common.close') }}">
                @include('partials.icon', ['name' => 'x', 'class' => 'size-5'])
            </button>
        </div>

        <div class="flex flex-col gap-4 px-5 py-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-type" class="{{ $ui::LABEL }}">{{ __('app.tasks.type') }}</label>
                    <select id="new-type" name="type" class="{{ $ui::INPUT }}">
                        @foreach (\App\Enums\TaskType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('type', 'task') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="new-status" class="{{ $ui::LABEL }}">{{ __('app.tasks.status') }}</label>
                    <select id="new-status" name="status_id" data-create-status class="{{ $ui::INPUT }}">
                        @foreach ($project->statuses as $status)
                            <option value="{{ $status->id }}" @selected((int) old('status_id') === $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="new-title" class="{{ $ui::LABEL }}">{{ __('app.tasks.title_field') }}</label>
                <input id="new-title" name="title" type="text" value="{{ old('title') }}" required maxlength="200" autofocus class="{{ $ui::INPUT }}">
            </div>

            <div>
                <label for="new-description" class="{{ $ui::LABEL }}">{{ __('app.tasks.description') }} <span class="font-normal text-neutral-400">({{ __('app.tasks.markdown') }})</span></label>
                <textarea id="new-description" name="description" rows="4" maxlength="20000" data-autosize class="{{ $ui::INPUT }}">{{ old('description') }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-assignee" class="{{ $ui::LABEL }}">{{ __('app.tasks.assignee') }}</label>
                    <select id="new-assignee" name="assignee_id" data-searchable class="{{ $ui::INPUT }}">
                        <option value="">{{ __('app.tasks.unassigned') }}</option>
                        @foreach ($contacts as $contact)
                            <option value="{{ $contact->id }}" data-dot="{{ $contact->color }}" @selected((int) old('assignee_id') === $contact->id)>{{ $contact->name }}</option>
                        @endforeach
                    </select>
                    @if ($contacts->isEmpty())
                        <p class="{{ $ui::HINT }}">{!! __('app.tasks.no_contacts', ['link' => '<a href="'.e(route('contacts.create')).'" class="font-medium text-brand-600 hover:underline dark:text-brand-400">'.e(__('app.contacts.new')).'</a>']) !!}</p>
                    @endif
                </div>
                <div>
                    <label for="new-priority" class="{{ $ui::LABEL }}">{{ __('app.tasks.priority') }}</label>
                    <select id="new-priority" name="priority" class="{{ $ui::INPUT }}">
                        @foreach (\App\Enums\Priority::cases() as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', 'medium') === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="new-start" class="{{ $ui::LABEL }}">{{ __('app.tasks.start_on') }}</label>
                    <input id="new-start" name="start_on" type="date" value="{{ old('start_on') }}" class="{{ $ui::INPUT }}">
                </div>
                <div>
                    <label for="new-due" class="{{ $ui::LABEL }}">{{ __('app.tasks.due_on') }}</label>
                    <input id="new-due" name="due_on" type="date" value="{{ old('due_on') }}" class="{{ $ui::INPUT }}">
                </div>
                <div>
                    <label for="new-estimate" class="{{ $ui::LABEL }}">{{ __('app.tasks.estimate') }}</label>
                    <input id="new-estimate" name="estimate" type="number" min="0" max="999" value="{{ old('estimate') }}" placeholder="{{ __('app.tasks.estimate_hint') }}" class="{{ $ui::INPUT }}">
                </div>
            </div>

            @if ($project->labels->isNotEmpty())
                <fieldset>
                    <legend class="{{ $ui::LABEL }}">{{ __('app.labels.title') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($project->labels as $label)
                            <label class="label-toggle cursor-pointer">
                                <input type="checkbox" name="labels[]" value="{{ $label->id }}" class="peer sr-only" @checked(in_array($label->id, array_map('intval', (array) old('labels', []))))>
                                <span class="label-chip inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold" style="--label: {{ $label->color }}">{{ $label->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>

        <div class="flex justify-end gap-2 border-t border-neutral-100 px-5 py-4 dark:border-white/5">
            <button type="button" data-dialog-close class="{{ $ui::BTN_SECONDARY }}">{{ __('app.common.cancel') }}</button>
            <button type="submit" class="{{ $ui::BTN_PRIMARY }}">{{ __('app.tasks.create') }}</button>
        </div>
    </form>
</dialog>
