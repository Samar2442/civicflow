<?php

namespace App\Services;

use App\Models\EmergencyAlert;
use App\Models\EmergencyAlertDelivery;
use App\Models\User;
use App\Notifications\CivicFlowOperationalNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmergencyAlertService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function publish(User $actor, array $data): EmergencyAlert
    {
        return DB::transaction(function () use ($actor, $data): EmergencyAlert {
            $ref = 'ALT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

            $alert = EmergencyAlert::create([
                'reference_code' => $ref,
                'municipality_id' => $data['municipality_id'],
                'ward_id' => $data['ward_id'] ?? null,
                'created_by' => $actor->id,
                'category' => $data['category'],
                'severity' => $data['severity'],
                'title' => $data['title'],
                'instructions' => $data['instructions'],
                'status' => 'active',
                'published_at' => now(),
                'expires_at' => $data['expires_at'] ?? null,
            ]);

            $this->dispatchNotifications($alert);

            $this->auditLogger->log(
                action: 'emergency_alert.published',
                actor: $actor,
                auditable: $alert,
                newValues: ['reference_code' => $ref, 'severity' => $alert->severity],
                municipalityId: $alert->municipality_id,
            );

            return $alert;
        });
    }

    public function acknowledge(User $actor, EmergencyAlert $alert): EmergencyAlert
    {
        $alert->update([
            'status' => 'acknowledged',
            'acknowledged_by' => $actor->id,
            'acknowledged_at' => now(),
        ]);

        $this->auditLogger->log(
            action: 'emergency_alert.acknowledged',
            actor: $actor,
            auditable: $alert,
            municipalityId: $alert->municipality_id,
        );

        return $alert->refresh();
    }

    public function withdraw(User $actor, EmergencyAlert $alert, string $reason): EmergencyAlert
    {
        $alert->update([
            'status' => 'withdrawn',
            'withdrawn_by' => $actor->id,
            'withdrawn_at' => now(),
            'withdrawal_reason' => $reason,
        ]);

        $this->auditLogger->log(
            action: 'emergency_alert.withdrawn',
            actor: $actor,
            auditable: $alert,
            metadata: ['reason' => $reason],
            municipalityId: $alert->municipality_id,
        );

        return $alert->refresh();
    }

    private function dispatchNotifications(EmergencyAlert $alert): void
    {
        $users = User::where('municipality_id', $alert->municipality_id)
            ->where('is_active', true)
            ->limit(200)
            ->get();

        foreach ($users as $user) {
            $key = "alert-{$alert->id}-user-{$user->id}-database";
            $delivery = EmergencyAlertDelivery::firstOrCreate(
                ['idempotency_key' => $key],
                [
                    'emergency_alert_id' => $alert->id,
                    'user_id' => $user->id,
                    'channel' => 'database',
                    'delivered_at' => now(),
                ]
            );

            if ($delivery->wasRecentlyCreated) {
                $user->notify(new CivicFlowOperationalNotification(
                    eventType: 'emergency_alert',
                    title: '[' . strtoupper($alert->severity) . '] ' . $alert->title,
                    message: $alert->instructions,
                    referenceCode: $alert->alert_code,
                    actionUrl: route('alerts.public'),
                ));
            }
        }
    }
}
