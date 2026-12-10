<?php

namespace App\Services;

use App\Enums\ContractorVerificationStatus;
use App\Models\Contractor;
use App\Models\ContractorPerformance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContractorService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function register(User $actor, array $data): Contractor
    {
        return DB::transaction(function () use ($actor, $data): Contractor {
            $ref = 'CTR-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

            $contractor = Contractor::create([
                'reference_code' => $ref,
                'user_id' => $data['user_id'] ?? null,
                'municipality_id' => $data['municipality_id'],
                'business_name' => $data['business_name'],
                'contact_person' => $data['contact_person'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'registration_number' => $data['registration_number'],
                'service_categories' => $data['service_categories'] ?? [],
                'contract_start_date' => $data['contract_start_date'] ?? null,
                'contract_expiry_date' => $data['contract_expiry_date'] ?? null,
                'contract_status' => $data['contract_status'] ?? 'active',
                'verification_status' => ContractorVerificationStatus::PENDING_VERIFICATION->value,
            ]);

            ContractorPerformance::create([
                'contractor_id' => $contractor->id,
                'municipality_id' => $contractor->municipality_id,
                'completed_work_orders_count' => 0,
                'calculated_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'contractor.registered',
                actor: $actor,
                auditable: $contractor,
                newValues: ['reference_code' => $ref, 'business_name' => $contractor->business_name],
                municipalityId: $contractor->municipality_id,
            );

            return $contractor;
        });
    }

    public function updateVerification(
        User $admin,
        Contractor $contractor,
        ContractorVerificationStatus $status,
        ?string $notes = null,
    ): Contractor {
        $prev = $contractor->verification_status;

        $contractor->update([
            'verification_status' => $status->value,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'verification_notes' => $notes,
        ]);

        $this->auditLogger->log(
            action: 'contractor.verification_updated',
            actor: $admin,
            auditable: $contractor,
            oldValues: ['verification_status' => $prev->value],
            newValues: ['verification_status' => $status->value],
            metadata: ['notes' => $notes],
            municipalityId: $contractor->municipality_id,
        );

        return $contractor->refresh();
    }
}
