<?php

namespace App\Models\Concerns;

use App\Enums\RoleSlug;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

trait HasRolesAndPermissions
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['municipality_id', 'assigned_by'])
            ->withTimestamps();
    }

    public function hasRole(string|RoleSlug $role, ?int $municipalityId = null): bool
    {
        $slug = $role instanceof RoleSlug ? $role->value : $role;

        $roles = $this->relationLoaded('roles') ? $this->roles : $this->roles()->get();

        return $roles->contains(function (Role $assigned) use ($slug, $municipalityId) {
            if ($assigned->slug !== $slug) {
                return false;
            }

            if ($municipalityId === null || $slug === RoleSlug::SUPER_ADMIN->value) {
                return true;
            }

            return (int) $assigned->pivot->municipality_id === $municipalityId;
        });
    }

    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleSlug::SUPER_ADMIN);
    }

    public function getAllPermissionSlugs(): Collection
    {
        $roles = $this->relationLoaded('roles')
            ? $this->roles->loadMissing('permissions')
            : $this->roles()->with('permissions')->get();

        return $roles
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->getAllPermissionSlugs()->contains($permissionSlug);
    }

    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $owned = $this->getAllPermissionSlugs();
        foreach ($permissionSlugs as $slug) {
            if ($owned->contains($slug)) {
                return true;
            }
        }

        return false;
    }

    public function primaryRoleSlug(): ?RoleSlug
    {
        $priority = [
            RoleSlug::SUPER_ADMIN,
            RoleSlug::MUNICIPAL_ADMIN,
            RoleSlug::DEPARTMENT_HEAD,
            RoleSlug::AUDITOR,
            RoleSlug::FIELD_OFFICER,
            RoleSlug::CONTRACTOR,
            RoleSlug::CITIZEN,
        ];

        foreach ($priority as $candidate) {
            if ($this->hasRole($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function requiresMfa(): bool
    {
        foreach (RoleSlug::cases() as $role) {
            if ($role->requiresMfa() && $this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }
}
