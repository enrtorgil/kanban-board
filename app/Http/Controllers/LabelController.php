<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Project;
use App\Support\Colors;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LabelController extends Controller
{
    public const MAX = 100;

    public function store(Request $request, Project $project): RedirectResponse
    {
        if ($project->labels()->count() >= self::MAX) {
            throw ValidationException::withMessages(['name' => __('app.labels.too_many', ['max' => self::MAX])]);
        }

        $project->labels()->create($this->validated($request, $project));

        return back()->with('status', __('app.labels.created'));
    }

    public function update(Request $request, Project $project, Label $label): RedirectResponse
    {
        $label->update($this->validated($request, $project, $label));

        return back()->with('status', __('app.labels.saved'));
    }

    public function destroy(Project $project, Label $label): RedirectResponse
    {
        $label->delete();

        return back()->with('status', __('app.labels.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Project $project, ?Label $label = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique('labels', 'name')->where('project_id', $project->id)->ignore($label)],
            'color' => ['required', Colors::RULE],
        ]);
    }
}
