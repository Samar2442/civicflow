<?php

namespace App\Http\Controllers\Incidents;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentEvidence;
use App\Services\IncidentEvidenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentEvidenceController extends Controller
{
    public function __construct(
        private readonly IncidentEvidenceService $evidenceService,
    ) {}

    public function view(Request $request, Incident $incident, IncidentEvidence $evidence): StreamedResponse
    {
        $this->authorize('viewEvidence', [$incident, $evidence]);

        $path = ($request->boolean('thumb') && $evidence->thumbnail_path)
            ? $evidence->thumbnail_path
            : $evidence->path;

        abort_unless(Storage::disk($evidence->disk)->exists($path), 404);

        return Storage::disk($evidence->disk)->response($path, $evidence->original_name);
    }

    public function destroy(Request $request, Incident $incident, IncidentEvidence $evidence): RedirectResponse
    {
        $this->authorize('deleteEvidence', $incident);

        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->evidenceService->delete($request->user(), $evidence, $request->input('reason'));

        return back()->with('status', 'Evidence archived and recorded in audit log.');
    }
}
