<?php

namespace App\Services;

use App\Models\Expenditure;
use App\Models\Incident;
use App\Models\Inspection;
use App\Models\SlaEvent;
use App\Models\WorkOrder;
use Illuminate\Support\Collection;

class IncidentTimelineService
{
    public function buildForIncident(Incident $incident): Collection
    {
        $events = collect();

        foreach ($incident->statusHistory as $h) {
            $events->push([
                'timestamp' => $h->recorded_at,
                'stage' => 'Incident Lifecycle',
                'title' => 'Status: ' . $h->new_status->label(),
                'actor' => $h->actor?->name ?? 'System',
                'details' => $h->reason,
            ]);
        }

        foreach ($incident->evidence as $ev) {
            $events->push([
                'timestamp' => $ev->created_at,
                'stage' => 'Evidence',
                'title' => "Uploaded {$ev->evidence_type}: {$ev->original_name}",
                'actor' => $ev->uploader?->name ?? 'Citizen',
                'details' => null,
            ]);
        }

        foreach ($incident->riskAssessments as $ra) {
            $events->push([
                'timestamp' => $ra->assessed_at,
                'stage' => 'Risk Engine',
                'title' => "Risk Scored {$ra->final_score}/100 ({$ra->classification->label()})",
                'actor' => $ra->assessor?->name ?? 'Automated Engine',
                'details' => $ra->trigger_event,
            ]);
        }

        foreach (Inspection::where('incident_id', $incident->id)->with('statusHistory.actor')->get() as $insp) {
            foreach ($insp->statusHistory as $ih) {
                $events->push([
                    'timestamp' => $ih->recorded_at,
                    'stage' => 'Field Inspection',
                    'title' => "{$insp->reference_code}: {$ih->new_status->label()}",
                    'actor' => $ih->actor?->name ?? 'System',
                    'details' => $ih->reason,
                ]);
            }
        }

        $workOrders = WorkOrder::where('incident_id', $incident->id)->with('statusHistory.actor')->get();
        foreach ($workOrders as $wo) {
            foreach ($wo->statusHistory as $wh) {
                $events->push([
                    'timestamp' => $wh->recorded_at,
                    'stage' => 'Work Order',
                    'title' => "{$wo->reference_code}: {$wh->new_status->label()}",
                    'actor' => $wh->actor?->name ?? 'System',
                    'details' => $wh->reason,
                ]);
            }

            foreach (Expenditure::where('work_order_id', $wo->id)->get() as $exp) {
                $events->push([
                    'timestamp' => $exp->created_at,
                    'stage' => 'Financial',
                    'title' => "Expenditure {$exp->transaction_ref} ({$exp->payment_status->label()})",
                    'actor' => $exp->submitter?->name ?? 'Staff',
                    'details' => '$' . number_format($exp->amount_cents / 100, 2),
                ]);
            }
        }

        foreach (SlaEvent::where('incident_id', $incident->id)->get() as $se) {
            $events->push([
                'timestamp' => $se->occurred_at,
                'stage' => 'SLA Engine',
                'title' => 'SLA ' . ucwords(str_replace('_', ' ', $se->event_type)),
                'actor' => 'Autonomous SLA',
                'details' => $se->details,
            ]);
        }

        return $events->sortByDesc('timestamp')->values();
    }
}
