<?php

namespace App\Traits;

use App\Models\Role;
use Illuminate\Support\Facades\Cache;

trait PermissionTrait
{
    public function hasPermission($permission): bool
    {
        if ($this->is_superuser) {
            return true;
        }

        $role = session('role') ?? (($this->getAttributes()['primary_role_id'] ?? null) ? $this->role : null);
        if (! $role) {
            return false;
        }

        $permissions = Cache::remember(Role::permissionsCacheKey($role->id), 3600, fn () => $role->permissions()->get(['name', 'slug']));

        return $permissions->pluck('name')->contains($permission) || $permissions->pluck('slug')->contains($permission);
    }

    public function permissions()
    {
        return session('role')->permissions();
    }
}
