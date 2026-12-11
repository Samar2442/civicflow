<?php

namespace Database\Seeders\KolkataDemo;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\BudgetStatus;
use App\Enums\IncidentStatus;
use App\Enums\InspectionStatus;
use App\Enums\PaymentStatus;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Enums\WorkOrderStatus;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMaintenanceHistory;
use App\Models\Budget;
use App\Models\BudgetCategory;
use App\Models\CommunityVerification;
use App\Models\Contractor;
use App\Models\Department;
use App\Models\EmergencyAlert;
use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentEvidence;
use App\Models\Inspection;
use App\Models\Municipality;
use App\Models\RiskAssessment;
use App\Models\RiskFactorConfiguration;
use App\Models\SlaPolicy;
use App\Models\SlaTracking;
use App\Models\User;
use App\Models\Ward;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KolkataOperationsSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261211);

        $municipalities = Municipality::whereIn('dataset_type', ['kma_demo', 'synthetic_placeholder'])
            ->with(['wards', 'departments'])
            ->orderBy('id')
            ->get();

        if ($municipalities->isEmpty()) {
            return;
        }

        $assetCategories = AssetCategory::where('is_active', true)->get();
        $incidentCategories = IncidentCategory::where('is_active', true)->get();
        $budgetCategory = BudgetCategory::first();

        $citizens = User::where('is_demo_data', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::CITIZEN->value))
            ->get();
        $officers = User::where('is_demo_data', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::FIELD_OFFICER->value))
            ->get()
            ->keyBy('municipality_id');
        $admins = User::where('is_demo_data', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', RoleSlug::MUNICIPAL_ADMIN->value))
            ->get();
        $contractors = Contractor::where('is_demo_data', true)->get();
        $fallbackActor = $admins->first() ?? $officers->first() ?? User::first();

        if ($assetCategories->isEmpty() || $incidentCategories->isEmpty() || $citizens->isEmpty() || ! $fallbackActor) {
            return;
        }

        // 1. 350 Infrastructure Assets across 50 KMA ULBs
        $conditions = [
            AssetCondition::EXCELLENT,
            AssetCondition::GOOD,
            AssetCondition::GOOD,
            AssetCondition::FAIR,
            AssetCondition::FAIR,
            AssetCondition::POOR,
            AssetCondition::CRITICAL,
        ];
        $assetStatuses = [
            AssetStatus::OPERATIONAL,
            AssetStatus::OPERATIONAL,
            AssetStatus::OPERATIONAL,
            AssetStatus::UNDER_MAINTENANCE,
            AssetStatus::TEMPORARILY_UNAVAILABLE,
        ];

        $assetTemplates = ['Arterial Road Segment', 'Stormwater Drain Line', 'LED Streetlight Feeder', 'Potable Water Main', 'Municipal Culvert', 'Community Park Zone', 'Substation Feeder Pillar', 'Pedestrian Footpath', 'Public Utility Block', 'Traffic Signal Junction'];
        $assets = [];

        for ($i = 1; $i <= 350; $i++) {
            $mun = $municipalities[($i - 1) % $municipalities->count()];
            $ward = $mun->wards->isNotEmpty() ? $mun->wards[$i % $mun->wards->count()] : null;
            $dept = $mun->departments->isNotEmpty() ? $mun->departments[$i % $mun->departments->count()] : null;
            $cat = $assetCategories[$i % $assetCategories->count()];
            $lat = round(((float) $mun->center_latitude) + (mt_rand(-110, 110) / 10000), 6);
            $lng = round(((float) $mun->center_longitude) + (mt_rand(-110, 110) / 10000), 6);
            $cond = $conditions[$i % count($conditions)];
            $status = $assetStatuses[$i % count($assetStatuses)];

            $asset = Asset::updateOrCreate(
                ['asset_code' => sprintf('AST-KMA-%04d', $i)],
                [
                    'name' => $assetTemplates[$i % count($assetTemplates)] . " ({$mun->code} #" . (($i % 9) + 1) . ')',
                    'category_id' => $cat->id,
                    'municipality_id' => $mun->id,
                    'ward_id' => $ward?->id,
                    'department_id' => $dept?->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'location' => DB::raw("ST_SRID(POINT({$lng}, {$lat}), 4326)"),
                    'address' => "Synthetic Demo Sector, {$mun->name}, {$mun->district}",
                    'condition' => $cond,
                    'operational_status' => $status,
                    'installation_date' => now()->subYears(mt_rand(1, 18))->toDateString(),
                    'last_inspection_at' => now()->subDays(mt_rand(5, 180)),
                    'next_inspection_at' => now()->addDays(mt_rand(15, 120)),
                    'estimated_replacement_cost' => mt_rand(150000, 4500000),
                    'is_public' => true,
                    'is_demo_data' => true,
                ]
            );
            $assets[] = $asset;
        }

        // 2. 450 Citizen Incidents across last 90 days
        $statusMix = [
            IncidentStatus::SUBMITTED,
            IncidentStatus::UNDER_VALIDATION,
            IncidentStatus::ACCEPTED,
            IncidentStatus::ASSIGNED,
            IncidentStatus::INSPECTION_PENDING,
            IncidentStatus::WORK_ORDER_PENDING,
            IncidentStatus::IN_PROGRESS,
            IncidentStatus::AWAITING_CITIZEN_VERIFICATION,
            IncidentStatus::RESOLVED,
            IncidentStatus::RESOLVED,
            IncidentStatus::CLOSED,
            IncidentStatus::CLOSED,
            IncidentStatus::REJECTED,
        ];
        $priorities = [
            PriorityLevel::LOW,
            PriorityLevel::MODERATE,
            PriorityLevel::MODERATE,
            PriorityLevel::HIGH,
            PriorityLevel::HIGH,
            PriorityLevel::VERY_HIGH,
            PriorityLevel::CRITICAL,
        ];
        $incidentTitles = [
            'Severe carriageway pothole near transit stop',
            'Stormwater drain blockage causing waterlogging',
            'LED streetlight cluster outage on main avenue',
            'Potable water pipeline joint leakage',
            'Damaged pedestrian footpath slab',
            'Overflowing solid waste transfer point',
            'Bridge approach expansion joint wear',
            'Exposed electrical feeder box cover',
        ];

        $incidents = [];
        for ($i = 1; $i <= 450; $i++) {
            $asset = $assets[($i - 1) % count($assets)];
            $mun = $municipalities->firstWhere('id', $asset->municipality_id) ?? $municipalities[0];
            $citizen = $citizens[($i - 1) % $citizens->count()];
            $cat = $incidentCategories[$i % $incidentCategories->count()];
            $dept = $mun->departments->isNotEmpty() ? $mun->departments[$i % $mun->departments->count()] : null;
            $status = $statusMix[$i % count($statusMix)];
            $priority = $priorities[$i % count($priorities)];
            $riskScore = match ($priority) {
                PriorityLevel::CRITICAL => mt_rand(82, 97),
                PriorityLevel::VERY_HIGH => mt_rand(68, 81),
                PriorityLevel::HIGH => mt_rand(50, 67),
                PriorityLevel::MODERATE => mt_rand(30, 49),
                PriorityLevel::LOW => mt_rand(12, 29),
            };
            $daysAgo = mt_rand(0, 88);
            $createdAt = now()->subDays($daysAgo)->subHours(mt_rand(0, 23));
            $lat = round((float) $asset->latitude + (mt_rand(-20, 20) / 10000), 6);
            $lng = round((float) $asset->longitude + (mt_rand(-20, 20) / 10000), 6);

            $incident = Incident::updateOrCreate(
                ['reference_code' => sprintf('CVF-KMA-%06d', $i)],
                [
                    'municipality_id' => $mun->id,
                    'ward_id' => $asset->ward_id,
                    'department_id' => $dept?->id,
                    'category_id' => $cat->id,
                    'asset_id' => $asset->id,
                    'reporter_id' => $citizen->id,
                    'title' => $incidentTitles[$i % count($incidentTitles)] . " ({$mun->code})",
                    'description' => "Synthetic KMA demonstration report #{$i} for {$mun->name} ({$mun->district}).",
                    'status' => $status,
                    'priority_level' => $priority,
                    'risk_score' => $riskScore,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'location' => DB::raw("ST_SRID(POINT({$lng}, {$lat}), 4326)"),
                    'address' => "Synthetic Demo Location, {$mun->name}, {$mun->district}",
                    'observed_at' => $createdAt,
                    'consent_accepted' => true,
                    'submitted_at' => $createdAt,
                    'resolved_at' => in_array($status, [IncidentStatus::RESOLVED, IncidentStatus::CLOSED, IncidentStatus::AWAITING_CITIZEN_VERIFICATION], true)
                        ? (clone $createdAt)->addDays(mt_rand(1, 7))
                        : null,
                    'closed_at' => $status === IncidentStatus::CLOSED ? (clone $createdAt)->addDays(mt_rand(3, 10)) : null,
                    'is_demo_data' => true,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );
            $incidents[] = $incident;
        }

        // 3. 180 Inspections
        $inspStatuses = [InspectionStatus::SCHEDULED, InspectionStatus::ASSIGNED, InspectionStatus::IN_PROGRESS, InspectionStatus::AWAITING_REVIEW, InspectionStatus::APPROVED];
        for ($i = 1; $i <= 180; $i++) {
            $inc = $incidents[($i - 1) % count($incidents)];
            $officer = $officers->get($inc->municipality_id) ?? $fallbackActor;
            $status = $inspStatuses[$i % count($inspStatuses)];

            Inspection::updateOrCreate(
                ['reference_code' => sprintf('INSP-KMA-%06d', $i)],
                [
                    'incident_id' => $inc->id,
                    'asset_id' => $inc->asset_id,
                    'municipality_id' => $inc->municipality_id,
                    'ward_id' => $inc->ward_id,
                    'department_id' => $inc->department_id,
                    'inspector_id' => $officer->id,
                    'scheduled_by' => $fallbackActor->id,
                    'scheduled_at' => $inc->created_at->copy()->addHours(6),
                    'observed_condition' => $i % 3 === 0 ? AssetCondition::POOR : AssetCondition::FAIR,
                    'damage_severity' => $inc->priority_level,
                    'safety_assessment' => $inc->priority_level === PriorityLevel::CRITICAL ? 'hazardous' : 'caution_required',
                    'description' => "Field inspection #{$i} verified on synthetic demo site.",
                    'recommended_action' => 'Dispatch civil maintenance crew and verify repair.',
                    'status' => $status,
                    'is_demo_data' => true,
                ]
            );
        }

        // 4. 50 Municipal Budgets (1 per ULB)
        $budgetsByMun = [];
        foreach ($municipalities as $idx => $mun) {
            $dept = $mun->departments->first();
            $approvedCents = mt_rand(25000000, 85000000);
            $budget = Budget::updateOrCreate(
                [
                    'municipality_id' => $mun->id,
                    'fiscal_year' => '2026',
                    'title' => "KMA Demo Infrastructure Budget — {$mun->code}",
                ],
                [
                    'department_id' => $dept?->id,
                    'category_id' => $budgetCategory?->id,
                    'approved_amount_cents' => $approvedCents,
                    'allocated_amount_cents' => $approvedCents,
                    'reserved_amount_cents' => 0,
                    'committed_amount_cents' => 0,
                    'spent_amount_cents' => 0,
                    'status' => BudgetStatus::APPROVED,
                    'created_by' => $fallbackActor->id,
                    'approved_by' => $fallbackActor->id,
                    'approved_at' => now()->subMonths(2),
                    'is_demo_data' => true,
                ]
            );
            $budgetsByMun[$mun->id] = $budget;
        }

        // 5. 150 Work Orders & 60 Reconciled Expenditures
        $workOrders = [];
        for ($i = 1; $i <= 150; $i++) {
            $inc = $incidents[($i - 1) % count($incidents)];
            $contractor = $contractors->isNotEmpty() ? $contractors[$i % $contractors->count()] : null;
            $budget = $budgetsByMun[$inc->municipality_id] ?? null;

            $isCompletedIncident = in_array($inc->status, [IncidentStatus::RESOLVED, IncidentStatus::CLOSED, IncidentStatus::AWAITING_CITIZEN_VERIFICATION], true);
            $woStatus = $isCompletedIncident
                ? WorkOrderStatus::COMPLETED
                : ($inc->status === IncidentStatus::IN_PROGRESS ? WorkOrderStatus::IN_PROGRESS : WorkOrderStatus::ASSIGNED);

            $estCents = mt_rand(150000, 2200000);
            $actualCents = $woStatus === WorkOrderStatus::COMPLETED ? (int) round($estCents * (mt_rand(90, 112) / 100)) : 0;

            $wo = WorkOrder::updateOrCreate(
                ['reference_code' => sprintf('WO-KMA-%06d', $i)],
                [
                    'incident_id' => $inc->id,
                    'asset_id' => $inc->asset_id,
                    'municipality_id' => $inc->municipality_id,
                    'ward_id' => $inc->ward_id,
                    'department_id' => $inc->department_id,
                    'contractor_id' => $contractor?->id,
                    'created_by' => $fallbackActor->id,
                    'budget_id' => $budget?->id,
                    'title' => "Repair Work Order #{$i} ({$inc->reference_code})",
                    'description' => 'Synthetic KMA infrastructure repair work order.',
                    'priority' => $inc->priority_level,
                    'status' => $woStatus,
                    'estimated_cost_cents' => $estCents,
                    'approved_cost_cents' => $estCents,
                    'actual_cost_cents' => $actualCents,
                    'planned_start_date' => $inc->created_at->toDateString(),
                    'expected_completion_date' => $inc->created_at->copy()->addDays(7)->toDateString(),
                    'actual_completed_at' => $woStatus === WorkOrderStatus::COMPLETED ? $inc->created_at->copy()->addDays(mt_rand(2, 6)) : null,
                    'is_demo_data' => true,
                ]
            );
            $workOrders[] = $wo;
        }

        // 60 Expenditures reconciled against completed/active work orders
        $expCount = 0;
        foreach ($workOrders as $idx => $wo) {
            if ($expCount >= 60) {
                break;
            }
            if ($wo->actual_cost_cents <= 0) {
                continue;
            }
            $expCount++;
            $budget = $budgetsByMun[$wo->municipality_id] ?? null;
            if (! $budget) {
                continue;
            }

            Expenditure::updateOrCreate(
                ['transaction_ref' => sprintf('EXP-KMA-%05d', $expCount)],
                [
                    'municipality_id' => $wo->municipality_id,
                    'department_id' => $wo->department_id,
                    'budget_id' => $budget->id,
                    'work_order_id' => $wo->id,
                    'contractor_id' => $wo->contractor_id,
                    'expense_category' => 'Infrastructure Repair',
                    'description' => "Synthetic KMA expenditure for {$wo->reference_code}",
                    'amount_cents' => $wo->actual_cost_cents,
                    'transaction_date' => now()->subDays(mt_rand(1, 45))->toDateString(),
                    'invoice_reference' => sprintf('INV-KMA-%05d', $expCount),
                    'payment_status' => PaymentStatus::PAID,
                    'submitted_by' => $fallbackActor->id,
                    'approved_by' => $fallbackActor->id,
                    'approved_at' => now()->subDays(2),
                    'paid_at' => now()->subDay(),
                    'is_public_summary' => true,
                    'is_demo_data' => true,
                ]
            );

            $budget->increment('spent_amount_cents', $wo->actual_cost_cents);
        }

        // 6. 100 Asset Maintenance Histories
        for ($i = 1; $i <= 100; $i++) {
            $asset = $assets[($i - 1) % count($assets)];
            AssetMaintenanceHistory::create([
                'asset_id' => $asset->id,
                'municipality_id' => $asset->municipality_id,
                'department_id' => $asset->department_id,
                'recorded_by' => $fallbackActor->id,
                'maintenance_type' => $i % 2 === 0 ? 'preventive' : 'corrective',
                'description' => "Synthetic KMA maintenance log #{$i} for {$asset->asset_code}.",
                'started_at' => now()->subDays(mt_rand(10, 180))->toDateString(),
                'completed_at' => now()->subDays(mt_rand(1, 9))->toDateString(),
                'cost' => mt_rand(5000, 95000),
            ]);
        }

        // 7. 100 Incident Evidence Metadata Records
        for ($i = 1; $i <= 100; $i++) {
            $inc = $incidents[($i - 1) % count($incidents)];
            IncidentEvidence::create([
                'incident_id' => $inc->id,
                'municipality_id' => $inc->municipality_id,
                'uploaded_by' => $inc->reporter_id,
                'disk' => 'local',
                'path' => sprintf('demo/evidence/kma-sample-%03d.jpg', $i),
                'original_name' => sprintf('kma-demo-photo-%03d.jpg', $i),
                'mime_type' => 'image/jpeg',
                'extension' => 'jpg',
                'size_bytes' => mt_rand(45000, 420000),
                'width' => 1280,
                'height' => 720,
                'evidence_type' => 'before',
                'is_public' => true,
            ]);
        }

        // 8. 80 Risk Assessment Records
        for ($i = 1; $i <= 80; $i++) {
            $inc = $incidents[($i - 1) % count($incidents)];
            $policy = RiskFactorConfiguration::firstOrCreate(
                ['municipality_id' => $inc->municipality_id],
                [
                    'version' => 1,
                    'weights' => RiskFactorConfiguration::DEFAULT_WEIGHTS,
                    'bands' => RiskFactorConfiguration::DEFAULT_BANDS,
                    'duplicate_weights' => RiskFactorConfiguration::DEFAULT_DUPLICATE_WEIGHTS,
                ]
            );

            RiskAssessment::create([
                'incident_id' => $inc->id,
                'municipality_id' => $inc->municipality_id,
                'configuration_id' => $policy->id,
                'final_score' => $inc->risk_score ?? 55.00,
                'classification' => $inc->priority_level ?? PriorityLevel::MODERATE,
                'calculation_version' => 'v1.0-kma-demo',
                'trigger_event' => 'demo_seed',
                'assessed_by' => $fallbackActor->id,
                'assessed_at' => $inc->created_at,
            ]);
        }

        // 9. 20 Emergency Alerts (6 active, 14 acknowledged/resolved)
        $alertCategories = ['flooding', 'road_collapse', 'water_contamination', 'electrical_hazard', 'infrastructure_failure'];
        for ($i = 1; $i <= 20; $i++) {
            $mun = $municipalities[($i - 1) % $municipalities->count()];
            $ward = $mun->wards->first();
            $isActive = $i <= 6;

            EmergencyAlert::updateOrCreate(
                ['reference_code' => sprintf('ALT-KMA-%03d', $i)],
                [
                    'municipality_id' => $mun->id,
                    'ward_id' => $ward?->id,
                    'created_by' => $fallbackActor->id,
                    'category' => $alertCategories[$i % count($alertCategories)],
                    'severity' => $i <= 3 ? 'emergency' : ($i <= 8 ? 'critical' : 'warning'),
                    'title' => "KMA Demo Advisory #{$i}: {$mun->name}",
                    'instructions' => "Synthetic demonstration alert for {$mun->name} ({$mun->district}). Follow municipal traffic and safety diversions.",
                    'status' => $isActive ? 'active' : 'resolved',
                    'published_at' => now()->subHours($i * 4),
                    'expires_at' => now()->addDays(3),
                    'is_demo_data' => true,
                ]
            );
        }

        // 10. 40 Community Verification Records
        $verifiable = collect($incidents)->filter(fn ($inc) => in_array($inc->status, [
            IncidentStatus::AWAITING_CITIZEN_VERIFICATION,
            IncidentStatus::RESOLVED,
            IncidentStatus::CLOSED,
        ], true))->values();

        $verCount = 0;
        foreach ($verifiable as $idx => $inc) {
            if ($verCount >= 40) {
                break;
            }
            $cit = $citizens[($idx + 15) % $citizens->count()];
            CommunityVerification::updateOrCreate(
                ['incident_id' => $inc->id, 'citizen_id' => $cit->id],
                [
                    'municipality_id' => $inc->municipality_id,
                    'verification_status' => $idx % 5 === 0 ? 'issue_persists' : 'repair_complete',
                    'notes' => 'Synthetic KMA community verification response.',
                    'submitted_at' => now()->subDays(mt_rand(0, 10)),
                ]
            );
            $verCount++;
        }

        // 11. 30 SLA Tracking Records
        for ($i = 1; $i <= 30; $i++) {
            $inc = $incidents[($i - 1) % count($incidents)];
            $policy = SlaPolicy::firstOrCreate(
                [
                    'municipality_id' => $inc->municipality_id,
                    'priority_level' => $inc->priority_level ?? PriorityLevel::MODERATE,
                ],
                [
                    'response_minutes' => 120,
                    'resolution_minutes' => 1440,
                    'working_hours_only' => false,
                    'is_active' => true,
                ]
            );

            $breached = $i % 6 === 0;
            SlaTracking::updateOrCreate(
                ['incident_id' => $inc->id],
                [
                    'municipality_id' => $inc->municipality_id,
                    'sla_policy_id' => $policy->id,
                    'started_at' => $inc->created_at,
                    'response_due_at' => $inc->created_at->copy()->addMinutes($policy->response_minutes),
                    'resolution_due_at' => $inc->created_at->copy()->addMinutes($policy->resolution_minutes),
                    'current_escalation_level' => $breached ? 1 : 0,
                    'status' => $breached ? 'breached' : ($inc->resolved_at ? 'met' : 'on_track'),
                ]
            );
        }
    }
}
