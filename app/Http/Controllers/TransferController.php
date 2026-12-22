<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\Transfer\ProjectExporter;
use App\Support\Transfer\ProjectImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransferController extends Controller
{
    public function export(Project $project): StreamedResponse
    {
        return $this->download(ProjectExporter::export(collect([$project])), ProjectExporter::filename($project));
    }

    public function exportAll(Request $request): StreamedResponse
    {
        return $this->download(ProjectExporter::export($request->user()->projects()->orderBy('name')->get()), ProjectExporter::filename());
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'replace' => ['nullable', 'boolean'],
            'file' => ['required', 'file', 'max:'.(ProjectImporter::MAX_BYTES / 1024), 'extensions:json', 'mimetypes:application/json,text/plain'],
        ]);

        $projects = ProjectImporter::import(
            $request->user(),
            ProjectImporter::decode((string) $request->file('file')->get()),
            $request->boolean('replace'),
        );

        $redirect = $projects->count() === 1
            ? redirect()->route('projects.show', $projects->first())
            : redirect()->route('projects.index');

        return $redirect->with('status', trans_choice('app.transfer.imported', $projects->count(), ['count' => $projects->count()]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function download(array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(
            fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            $filename,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }
}
