<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Colors;
use App\Support\ProjectTemplates;
use App\Support\SampleProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');

        $projects = $request->user()->projects()
            ->with('user')
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->withCount([
                'members',
                'tasks',
                'tasks as done_count' => fn ($query) => $query->whereNotNull('completed_at'),
            ])
            ->orderByDesc('project_user.is_favorite')
            ->orderBy('name')
            ->get();

        return view('projects.index', [
            'projects' => $projects,
            'archived' => $archived,
            'archivedCount' => $request->user()->projects()->whereNotNull('archived_at')->count(),
        ]);
    }

    public function create(): View
    {
        return view('projects.create', ['project' => new Project(['color' => Colors::random()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules($request) + [
            'template' => ['required', Rule::in(array_keys(ProjectTemplates::TEMPLATES))],
        ]);

        $project = DB::transaction(function () use ($request, $validated) {
            $project = $request->user()->ownedProjects()->create(Arr::except($validated, 'template'));
            ProjectTemplates::apply($project, $validated['template']);

            return $project;
        });

        return redirect()->route('projects.show', $project)->with('status', __('app.projects.created'));
    }

    public function edit(Project $project): View
    {
        $project->load([
            'statuses' => fn ($query) => $query->withCount('tasks'),
            'labels' => fn ($query) => $query->withCount('tasks'),
            'members' => fn ($query) => $query->orderByRaw('project_user.role = ? desc', ['owner'])->orderBy('name'),
            'invitations',
        ]);

        return view('projects.edit', ['project' => $project]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($request->validate($this->rules($request, $project)));

        return redirect()->route('projects.edit', $project)->with('status', __('app.projects.saved'));
    }

    public function archive(Project $project): RedirectResponse
    {
        $project->archived_at = $project->isArchived() ? null : now();
        $project->save();

        return redirect()->route('projects.index')->with('status', __($project->isArchived() ? 'app.projects.archived' : 'app.projects.restored'));
    }

    /** One favorite per user, kept on their membership: it is the board shown on Home. */
    public function favorite(Request $request, Project $project): RedirectResponse
    {
        $user = $request->user();
        $favorite = ! $project->isFavoriteFor($user);

        DB::transaction(function () use ($user, $project, $favorite) {
            DB::table('project_user')->where('user_id', $user->id)->update(['is_favorite' => false]);
            DB::table('project_user')->where('user_id', $user->id)->where('project_id', $project->id)->update(['is_favorite' => $favorite]);
        });

        return back()->with('status', __($favorite ? 'app.projects.favorited' : 'app.projects.unfavorited', ['name' => $project->name]));
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()->route('projects.index')->with('status', __('app.projects.deleted'));
    }

    public function sample(Request $request): RedirectResponse
    {
        $project = SampleProject::create($request->user());

        return redirect()->route('projects.show', $project)->with('status', __('app.projects.sample_created'));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?Project $project = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'color' => ['required', Colors::RULE],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ];
    }
}
