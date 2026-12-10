<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UserRoleService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Assign a role to a target user with strict privilege-escalation and self-modification guards.
     *
     * @throws AuthorizationException
     */
    public function assignRole(User $actor, User $target, Role $role, ?int $municipalityId = null): void
    {
        if ($actor->id === $target->id) {
            throw new AuthorizationException('Users cannot modify their own roles or permissions.');
        }

        if (! $actor->hasPermission('role.assign') && ! $actor->isSuperAdmin()) {
            throw new AuthorizationException('You are not authorized to assign roles.');
        }

        if (! $actor->isSuperAdmin()) {
            if ($role->slug === RoleSlug::SUPER_ADMIN->value) {
                throw new AuthorizationException('Only a Super Admin can assign the Super Admin role.');
            }

            $effectiveMunicipalityId = $municipalityId ?? $target->municipality_id;
            if ((int) $actor->municipality_id !== (int) $effectiveMunicipalityId) {
                throw new AuthorizationException('Cross-municipality role assignment is prohibited.');
            }
        }

        DB::transaction(function () use ($actor, $target, $role, $municipalityId): void {
            $oldRoles = $target->roles()->pluck('slug')->all();

            $target->roles()->syncWithoutDetaching([
                $role->id => [
                    'municipality_id' => $municipalityId ?? $target->municipality_id,
                    'assigned_by' => $actor->id,
                ],
            ]);

            $target->unsetRelation('roles');
            $newRoles = $target->roles()->pluck('slug')->all();

            $this->auditLogger->log(
                action: 'user.role_assigned',
                actor: $actor,
                auditable: $target,
                oldValues: ['roles' => $oldRoles],
                newValues: ['roles' => $newRoles],
                municipalityId: $municipalityId ?? $target->municipality_id,
            );
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function revokeRole(User $actor, User $target, Role $role): void
    {
        if ($actor->id === $target->id) {
            throw new AuthorizationException('Users cannot modify their own roles or permissions.');
        }

        if (! $actor->hasPermission('role.assign') && ! $actor->isSuperAdmin()) {
            throw new AuthorizationException('You are not authorized to revoke roles.');
        }

        if (! $actor->isSuperAdmin()) {
            if ($role->slug === RoleSlug::SUPER_ADMIN->value) {
                throw new AuthorizationException('Only a Super Admin can revoke the Super Admin role.');
            }

            if ((int) $actor->municipality_id !== (int) $target->municipality_id) {
                throw new AuthorizationException('Cross-municipality role modification is prohibited.');
            }
        }

        DB::transaction(function () use ($actor, $target, $role): void {
            $oldRoles = $target->roles()->pluck('slug')->all();
            $target->roles()->detach($role->id);
            $target->unsetRelation('roles');
            $newRoles = $target->roles()->pluck('slug')->all();

            $this->auditLogger->log(
                action: 'user.role_revoked',
                actor: $actor,
                auditable: $target,
                oldValues: ['roles' => $oldRoles],
                newValues: ['roles' => $newRoles],
                municipalityId: $target->municipality_id,
            );
        });
    }
}
