<?php

namespace App\Modules\Core\Traits;

use Illuminate\Support\Facades\Gate;

trait HasPermissions
{
    /**
     * Check if user has permission.
     */
    public function hasPermission(string $permission, $model = null): bool
    {
        if (!auth()->check()) {
            return false;
        }

        if ($model) {
            return auth()->user()->can($permission, $model);
        }

        return auth()->user()->can($permission);
    }

    /**
     * Check if user has any of the given permissions.
     */
    public function hasAnyPermission(array $permissions, $model = null): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission, $model)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has all permissions.
     */
    public function hasAllPermissions(array $permissions, $model = null): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission, $model)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Authorize action.
     */
    protected function authorizeAction(string $ability, $arguments = []): void
    {
        if (!auth()->check()) {
            abort(403, 'Unauthorized');
        }

        Gate::authorize($ability, $arguments);
    }

    /**
     * Check if user is admin.
     */
    protected function isAdmin(): bool
    {
        return auth()->check() && auth()->user()->hasRole('admin');
    }

    /**
     * Check if user owns model.
     */
    protected function ownsModel($model, string $userIdColumn = 'user_id'): bool
    {
        return auth()->check() && $model->{$userIdColumn} === auth()->id();
    }
}