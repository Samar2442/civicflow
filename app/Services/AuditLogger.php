<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function log(
        string $action,
        ?User $actor = null,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        ?int $municipalityId = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->runningInConsole() ? null : request());

        $resolvedMunicipalityId = $municipalityId
            ?? ($auditable && isset($auditable->municipality_id) ? $auditable->municipality_id : null)
            ?? $actor?->municipality_id;

        return AuditLog::create([
            'municipality_id' => $resolvedMunicipalityId,
            'user_id' => $actor?->id,
            'action' => $action,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
