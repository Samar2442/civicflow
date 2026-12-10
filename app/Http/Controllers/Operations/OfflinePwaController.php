<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Inspection;
use App\Models\OfflineSyncOperation;
use App\Services\OfflineSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfflinePwaController extends Controller
{
    public function __construct(
        private readonly OfflineSyncService $syncService,
    ) {}

    public function workspace(Request $request): View
    {
        $user = $request->user();

        $inspections = Inspection::query()
            ->with(['incident:id,reference_code,title,address,latitude,longitude,status', 'asset:id,asset_code,name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->when($user->hasRole('field_officer'), fn ($q) => $q->where('inspector_id', $user->id))
            ->whereIn('status', ['scheduled', 'assigned', 'in_progress', 'reinspection_required'])
            ->latest('scheduled_at')
            ->limit(50)
            ->get();

        $recentSyncs = OfflineSyncOperation::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(25)
            ->get();

        return view('operations.pwa.workspace', compact('inspections', 'recentSyncs'));
    }

    public function tasks(Request $request): JsonResponse
    {
        $user = $request->user();

        $inspections = Inspection::query()
            ->with(['incident:id,reference_code,title,address,latitude,longitude,status', 'asset:id,asset_code,name'])
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('municipality_id', $user->municipality_id))
            ->when($user->hasRole('field_officer'), fn ($q) => $q->where('inspector_id', $user->id))
            ->whereIn('status', ['scheduled', 'assigned', 'in_progress', 'reinspection_required'])
            ->latest('scheduled_at')
            ->limit(50)
            ->get()
            ->map(fn (Inspection $insp) => [
                'id' => $insp->id,
                'reference_code' => $insp->reference_code,
                'status' => $insp->status,
                'scheduled_at' => $insp->scheduled_at?->toIso8601String(),
                'incident' => $insp->incident ? [
                    'id' => $insp->incident->id,
                    'reference_code' => $insp->incident->reference_code,
                    'title' => $insp->incident->title,
                    'address' => $insp->incident->address,
                    'latitude' => $insp->incident->latitude,
                    'longitude' => $insp->incident->longitude,
                ] : null,
                'asset' => $insp->asset ? [
                    'id' => $insp->asset->id,
                    'asset_code' => $insp->asset->asset_code,
                    'name' => $insp->asset->name,
                ] : null,
            ]);

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'tasks' => $inspections,
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operations' => ['required', 'array', 'min:1', 'max:50'],
            'operations.*.client_uuid' => ['required', 'uuid'],
            'operations.*.operation_type' => ['required', 'string', 'max:64'],
            'operations.*.entity_type' => ['required', 'string', 'max:64'],
            'operations.*.entity_id' => ['nullable', 'integer'],
            'operations.*.client_created_at' => ['nullable', 'date'],
            'operations.*.payload' => ['required', 'array'],
        ]);

        $results = [];
        foreach ($validated['operations'] as $operation) {
            $record = $this->syncService->process($request->user(), $operation);
            $results[] = [
                'client_uuid' => $record->client_uuid,
                'sync_status' => $record->status,
                'error_message' => $record->error_message,
                'server_acknowledgment' => $record->server_ack_at?->toIso8601String(),
            ];
        }

        return response()->json([
            'processed' => count($results),
            'results' => $results,
        ]);
    }
}
