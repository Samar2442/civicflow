<?php

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('asset.view');
    }

    public function view(User $user, Asset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $asset->municipality_id) {
            return false;
        }

        if (! $user->hasPermission('asset.view')) {
            return false;
        }

        if ($user->hasRole(RoleSlug::CITIZEN)) {
            return (bool) $asset->is_public;
        }

        if ($user->hasRole(RoleSlug::CONTRACTOR)) {
            return $asset->maintenanceHistories()
                ->where('contractor_user_id', $user->id)
                ->exists();
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD)) {
            return (int) $user->department_id === (int) $asset->department_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->hasPermission('asset.manage');
    }

    public function update(User $user, Asset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $asset->municipality_id) {
            return false;
        }

        if (! $user->hasPermission('asset.manage')) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD)) {
            return (int) $user->department_id === (int) $asset->department_id;
        }

        return true;
    }

    public function archive(User $user, Asset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $asset->municipality_id
            && $user->hasPermission('asset.archive');
    }

    public function inspect(User $user, Asset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return (int) $user->municipality_id === (int) $asset->municipality_id
            && $user->hasPermission('inspection.create');
    }

    public function recordMaintenance(User $user, Asset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $asset->municipality_id) {
            return false;
        }

        if (! $user->hasPermission('maintenance.create')) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD)) {
            return (int) $user->department_id === (int) $asset->department_id;
        }

        return true;
    }

    public function manageDocuments(User $user, Asset $asset): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $user->municipality_id !== (int) $asset->municipality_id) {
            return false;
        }

        if (! $user->hasPermission('asset.manage_documents')) {
            return false;
        }

        if ($user->hasRole(RoleSlug::DEPARTMENT_HEAD)) {
            return (int) $user->department_id === (int) $asset->department_id;
        }

        return true;
    }

    public function viewFinancial(User $user, Asset $asset): bool
    {
        return $this->view($user, $asset) && ($user->isSuperAdmin() || $user->hasPermission('asset.view_financial'));
    }

    public function viewDocument(User $user, Asset $asset, AssetDocument $document): bool
    {
        if ((int) $document->asset_id !== (int) $asset->id) {
            return false;
        }

        if (! $this->view($user, $asset)) {
            return false;
        }

        if ($user->hasRole(RoleSlug::CITIZEN)) {
            return (bool) $document->is_public;
        }

        return true;
    }
}
