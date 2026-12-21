<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Support\Colors;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContactController extends Controller
{
    public const MAX = 1000;

    public function index(Request $request): View
    {
        $contacts = $request->user()->contacts()
            ->withCount(['tasks as open_tasks_count' => fn ($query) => $query->whereNull('completed_at')])
            ->orderBy('name')
            ->get();

        return view('contacts.index', ['contacts' => $contacts]);
    }

    public function create(): View
    {
        return view('contacts.create', ['contact' => new Contact(['color' => Colors::random()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->contacts()->count() >= self::MAX) {
            throw ValidationException::withMessages(['name' => __('app.contacts.too_many', ['max' => self::MAX])]);
        }

        $request->user()->contacts()->create($this->validated($request));

        return redirect()->route('contacts.index')->with('status', __('app.contacts.created'));
    }

    public function edit(Contact $contact): View
    {
        $contact->load(['tasks' => fn ($query) => $query->with(['project', 'status'])->whereNull('completed_at')->orderBy('due_on')]);

        return view('contacts.edit', ['contact' => $contact]);
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $contact->update($this->validated($request));

        return redirect()->route('contacts.index')->with('status', __('app.contacts.saved'));
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()->route('contacts.index')->with('status', __('app.contacts.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-.\s]*$/'],
            'role' => ['nullable', 'string', 'max:120'],
            'color' => ['required', Colors::RULE],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
