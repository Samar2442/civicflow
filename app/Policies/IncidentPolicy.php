<?php

namespace App\Policies;

use App\Enums\IncidentStatus;
use App\Enums\RoleSlug;
use App\Models\Incident;
use App\Models\IncidentEvidence;
use App\Models\User;

class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->hasPermission('incident.view')
            || $user->hasPermission('incident.view_own');
    }

    public function view(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $incident->municipality_id) {
            return false;
        }

        if ($user->hasRole(RoleSlug::CITIZEN)) {
            return (int) $incident->reporter_id === (int) $user->id
                || $incident->reports()->where('citizen_id', $user->id)->exists();
        }

        if ($user->hasRole(RoleSlug::CONTRACTOR)) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD)) {
            return $incident->department_id === null
                || (int) $user->department_id === (int) $incident->department_id;
        }

        return $user->hasPermission('incident.view');
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('incident.report');
    }

    public function validate(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $incident->municipality_id
            && $user->hasPermission('incident.validate');
    }

    public function assign(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $incident->municipality_id
            && $user->hasPermission('incident.assign');
    }

    public function addInternalNote(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $incident->municipality_id
            && $user->hasPermission('incident.add_internal_note');
    }

    public function viewInternalNotes(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->hasRole(RoleSlug::CITIZEN) || $user->hasRole(RoleSlug::CONTRACTOR)) {
            return false;
        }

        return $this->view($user, $incident) && $user->hasPermission('incident.view');
    }

    public function uploadEvidence(User $user, Incident $incident): bool
    {
        if (! $this->view($user, $incident)) {
            return false;
        }

        if ($user->isSuperAdmin() || $user->hasPermission('incident.manage_evidence')) {
            return true;
        }

        return (int) $incident->reporter_id === (int) $user->id;
    }

    public function viewEvidence(User $user, Incident $incident, IncidentEvidence $evidence): bool
    {
        if ((int) $evidence->incident_id !== (int) $incident->id) {
            return false;
        }

        return $this->view($user, $incident);
    }

    public function deleteEvidence(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $incident->municipality_id
            && $user->hasPermission('incident.manage_evidence');
    }

    public function withdraw(User $user, Incident $incident): bool
    {
        return (int) $incident->reporter_id === (int) $user->id
            && $incident->status->isPending();
    }

    public function submitFeedback(User $user, Incident $incident): bool
    {
        return (int) $incident->reporter_id === (int) $user->id
            && in_array($incident->status, [
                IncidentStatus::RESOLVED,
                IncidentStatus::AWAITING_CITIZEN_VERIFICATION,
                IncidentStatus::CLOSED,
            ], true);
    }

    public function reviewDuplicates(User $user, Incident $incident): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $incident->municipality_id
            && $user->hasPermission('incident.review_duplicates');
    }
}
