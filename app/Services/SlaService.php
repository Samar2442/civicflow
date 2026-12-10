<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Enums\PriorityLevel;
use App\Enums\RoleSlug;
use App\Models\Incident;
use App\Models\MunicipalHoliday;
use App\Models\SlaEscalation;
use App\Models\SlaEvent;
use App\Models\SlaException;
use App\Models\SlaPolicy;
use App\Models\SlaTracking;
use App\Models\User;
use App\Notifications\CivicFlowOperationalNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SlaService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function resolvePolicy(Incident $incident): SlaPolicy
    {
        $priority = $incident->priority_level?->value ?? PriorityLevel::MODERATE->value;

        $policy = SlaPolicy::where('is_active', true)
            ->where('priority_level', $priority)
            ->where(function ($q) use ($incident) {
                $q->where('municipality_id', $incident->municipality_id)
                    ->orWhereNull('municipality_id');
            })
            ->where(function ($q) use ($incident) {
                $q->where('department_id', $incident->department_id)
                    ->orWhereNull('department_id');
            })
            ->where(function ($q) use ($incident) {
                $q->where('incident_category_id', $incident->category_id)
                    ->orWhereNull('incident_category_id');
            })
            ->orderByRaw('municipality_id IS NULL, department_id IS NULL, incident_category_id IS NULL')
            ->first();

        if ($policy) {
            return $policy;
        }

        return SlaPolicy::firstOrCreate(
            [
                'municipality_id' => null,
                'department_id' => null,
                'incident_category_id' => null,
                'priority_level' => $priority,
            ],
            [
                'response_minutes' => 240,
                'resolution_minutes' => 4320,
                'working_hours_only' => false,
                'timezone' => 'UTC',
                'is_active' => true,
            ]
        );
    }

    public function calculateDeadline(Carbon $startUtc, int $minutes, SlaPolicy $policy, ?int $municipalityId = null): Carbon
    {
        if (! $policy->working_hours_only) {
            return $startUtc->copy()->addMinutes($minutes);
        }

        $tz = $policy->timezone ?: 'UTC';
        $cursor = $startUtc->copy()->setTimezone($tz);
        $holidays = $municipalityId
            ? MunicipalHoliday::where('municipality_id', $municipalityId)
                ->whereDate('holiday_date', '>=', $cursor->toDateString())
                ->pluck('holiday_date')
                ->map(fn ($d) => $d->toDateString())
                ->all()
            : [];

        $remaining = $minutes;
        $startHour = $policy->work_start_hour;
        $endHour = $policy->work_end_hour;

        while ($remaining > 0) {
            if ($cursor->isWeekend() || in_array($cursor->toDateString(), $holidays, true)) {
                $cursor->addDay()->setTime($startHour, 0, 0);
                continue;
            }

            if ($cursor->hour < $startHour) {
                $cursor->setTime($startHour, 0, 0);
            } elseif ($cursor->hour >= $endHour) {
                $cursor->addDay()->setTime($startHour, 0, 0);
                continue;
            }

            $endOfWorkDay = $cursor->copy()->setTime($endHour, 0, 0);
            $availableToday = (int) $cursor->diffInMinutes($endOfWorkDay);

            if ($remaining <= $availableToday) {
                $cursor->addMinutes($remaining);
                $remaining = 0;
            } else {
                $remaining -= $availableToday;
                $cursor->addDay()->setTime($startHour, 0, 0);
            }
        }

        return $cursor->setTimezone('UTC');
    }

    public function startTracking(Incident $incident): SlaTracking
    {
        if ($existing = SlaTracking::where('incident_id', $incident->id)->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($incident): SlaTracking {
            $policy = $this->resolvePolicy($incident);
            $start = ($incident->submitted_at ?? $incident->created_at ?? now())->copy()->utc();

            $tracking = SlaTracking::create([
                'incident_id' => $incident->id,
                'municipality_id' => $incident->municipality_id,
                'sla_policy_id' => $policy->id,
                'started_at' => $start,
                'response_due_at' => $this->calculateDeadline($start, $policy->response_minutes, $policy, $incident->municipality_id),
                'resolution_due_at' => $this->calculateDeadline($start, $policy->resolution_minutes, $policy, $incident->municipality_id),
                'status' => 'on_track',
            ]);

            SlaEvent::firstOrCreate(
                ['idempotency_key' => "sla-started-{$tracking->id}"],
                [
                    'sla_tracking_id' => $tracking->id,
                    'incident_id' => $incident->id,
                    'municipality_id' => $incident->municipality_id,
                    'event_type' => 'started',
                    'details' => "SLA started under policy #{$policy->id}",
                    'occurred_at' => now(),
                ]
            );

            return $tracking;
        });
    }

    public function evaluateAllTrackings(): array
    {
        $summary = ['evaluated' => 0, 'approaching' => 0, 'breached' => 0, 'escalated' => 0];

        $trackings = SlaTracking::with(['incident', 'policy'])
            ->where('is_paused', false)
            ->whereNotIn('status', ['met', 'paused'])
            ->get();

        foreach ($trackings as $tracking) {
            $summary['evaluated']++;
            $incident = $tracking->incident;
            if (! $incident) {
                continue;
            }

            if (in_array($incident->status, [IncidentStatus::RESOLVED, IncidentStatus::CLOSED, IncidentStatus::REJECTED], true)) {
                $tracking->update(['status' => 'met', 'resolved_at' => $incident->resolved_at ?? now()]);
                SlaEvent::firstOrCreate(
                    ['idempotency_key' => "sla-met-{$tracking->id}"],
                    [
                        'sla_tracking_id' => $tracking->id,
                        'incident_id' => $incident->id,
                        'municipality_id' => $tracking->municipality_id,
                        'event_type' => 'met',
                        'details' => 'Incident resolved/closed.',
                        'occurred_at' => now(),
                    ]
                );
                continue;
            }

            $now = now();
            $totalWindow = max(1, $tracking->started_at->diffInMinutes($tracking->resolution_due_at));
            $approachingAt = $tracking->resolution_due_at->copy()->subMinutes((int) ceil($totalWindow * 0.25));

            if ($now->gte($tracking->resolution_due_at)) {
                $this->handleBreachAndEscalation($tracking, $incident, $summary);
            } elseif ($now->gte($approachingAt) && $tracking->status === 'on_track') {
                $tracking->update(['status' => 'approaching', 'approaching_notified_at' => $now]);
                $event = SlaEvent::firstOrCreate(
                    ['idempotency_key' => "sla-approaching-{$tracking->id}"],
                    [
                        'sla_tracking_id' => $tracking->id,
                        'incident_id' => $incident->id,
                        'municipality_id' => $tracking->municipality_id,
                        'event_type' => 'approaching_deadline',
                        'details' => 'Resolution deadline approaching (<=25% window remaining).',
                        'occurred_at' => $now,
                    ]
                );
                if ($event->wasRecentlyCreated) {
                    $this->notifyLevel($incident, 2, 'SLA Deadline Approaching', "Incident {$incident->reference_code} is approaching its SLA resolution deadline.");
                    $summary['approaching']++;
                }
            }
        }

        return $summary;
    }

    private function handleBreachAndEscalation(SlaTracking $tracking, Incident $incident, array &$summary): void
    {
        $now = now();

        if ($tracking->status !== 'breached') {
            $tracking->update(['status' => 'breached', 'breached_notified_at' => $now]);
            SlaEvent::firstOrCreate(
                ['idempotency_key' => "sla-breached-{$tracking->id}"],
                [
                    'sla_tracking_id' => $tracking->id,
                    'incident_id' => $incident->id,
                    'municipality_id' => $tracking->municipality_id,
                    'event_type' => 'breached',
                    'details' => 'SLA resolution deadline missed.',
                    'occurred_at' => $now,
                ]
            );
            $summary['breached']++;
        }

        // Escalate one level per evaluation up to Level 4 if not already escalated to that level
        $nextLevel = min(4, $tracking->current_escalation_level + 1);
        if ($nextLevel > $tracking->current_escalation_level) {
            $key = "sla-escalate-{$tracking->id}-lvl-{$nextLevel}";
            $event = SlaEvent::firstOrCreate(
                ['idempotency_key' => $key],
                [
                    'sla_tracking_id' => $tracking->id,
                    'incident_id' => $incident->id,
                    'municipality_id' => $tracking->municipality_id,
                    'event_type' => 'escalated',
                    'escalation_level' => $nextLevel,
                    'details' => "Escalated to Level {$nextLevel} due to SLA breach.",
                    'occurred_at' => $now,
                ]
            );

            if ($event->wasRecentlyCreated) {
                $prevLevel = $tracking->current_escalation_level;
                $tracking->update(['current_escalation_level' => $nextLevel]);

                $recipient = $this->notifyLevel(
                    $incident,
                    $nextLevel,
                    "SLA Escalation Level {$nextLevel}",
                    "Incident {$incident->reference_code} breached SLA and escalated to Level {$nextLevel}."
                );

                SlaEscalation::create([
                    'sla_tracking_id' => $tracking->id,
                    'incident_id' => $incident->id,
                    'municipality_id' => $tracking->municipality_id,
                    'previous_level' => $prevLevel,
                    'new_level' => $nextLevel,
                    'notified_user_id' => $recipient?->id,
                    'reason' => 'Automatic escalation on SLA resolution breach',
                    'escalated_at' => $now,
                ]);

                $this->auditLogger->log(
                    action: 'sla.escalated',
                    auditable: $tracking,
                    oldValues: ['level' => $prevLevel],
                    newValues: ['level' => $nextLevel],
                    municipalityId: $tracking->municipality_id,
                );

                $summary['escalated']++;
            }
        }
    }

    public function pauseWithException(User $admin, SlaTracking $tracking, string $reason, ?Carbon $until = null): SlaException
    {
        return DB::transaction(function () use ($admin, $tracking, $reason, $until): SlaException {
            $now = now();
            $tracking->update([
                'is_paused' => true,
                'paused_at' => $now,
                'status' => 'paused',
            ]);

            $exception = SlaException::create([
                'sla_tracking_id' => $tracking->id,
                'incident_id' => $tracking->incident_id,
                'municipality_id' => $tracking->municipality_id,
                'requested_by' => $admin->id,
                'approved_by' => $admin->id,
                'reason' => $reason,
                'status' => 'approved',
                'paused_from' => $now,
                'paused_until' => $until,
            ]);

            SlaEvent::create([
                'sla_tracking_id' => $tracking->id,
                'incident_id' => $tracking->incident_id,
                'municipality_id' => $tracking->municipality_id,
                'event_type' => 'paused',
                'details' => "SLA paused: {$reason}",
                'idempotency_key' => "sla-paused-{$tracking->id}-" . $now->timestamp,
                'occurred_at' => $now,
            ]);

            $this->auditLogger->log(
                action: 'sla.paused',
                actor: $admin,
                auditable: $exception,
                metadata: ['reason' => $reason],
                municipalityId: $tracking->municipality_id,
            );

            return $exception;
        });
    }

    private function notifyLevel(Incident $incident, int $level, string $title, string $message): ?User
    {
        $roleSlug = match ($level) {
            1 => RoleSlug::FIELD_OFFICER,
            2 => RoleSlug::DEPARTMENT_HEAD,
            3 => RoleSlug::MUNICIPAL_ADMIN,
            default => RoleSlug::SUPER_ADMIN,
        };

        $user = User::whereHas('roles', fn ($q) => $q->where('slug', $roleSlug->value))
            ->when($roleSlug !== RoleSlug::SUPER_ADMIN, fn ($q) => $q->where('municipality_id', $incident->municipality_id))
            ->first();

        if ($user) {
            $user->notify(new CivicFlowOperationalNotification(
                eventType: 'sla_escalation',
                title: $title,
                message: $message,
                referenceCode: $incident->reference_code,
                actionUrl: route('staff.incidents.show', $incident),
            ));
        }

        return $user;
    }
}
