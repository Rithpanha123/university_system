<?php

namespace App\Services\Access;

use App\Models\Role;
use App\Models\RoleFeaturePermission;
use App\Models\User;
use App\Models\UserPermissionOverride;
use Illuminate\Support\Facades\DB;

/**
 * Permission panel logic (Admin → Permissions):
 *   roles x features matrix with View / Create / Edit / Delete, plus per-user
 *   overrides that win over the role matrix for one user and one feature.
 *
 * Resolution order for a user + feature + action:
 *   1. user_permission_overrides row (individual override)
 *   2. role_feature_permissions row (role matrix)
 *   3. legacy fallback: config('permissions.{role}.modules'), which is what the
 *      application used before the matrix existed (keeps newly created roles and
 *      un-seeded installs working exactly as before).
 */
class PermissionService
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    /**
     * @return array<string, array{label: string, group: string, module: string, payment?: bool}>
     */
    public function features(): array
    {
        return (array) config('permissions.features', []);
    }

    /**
     * @return array{label: string, group: string, module: string, payment?: bool}|null
     */
    public function feature(string $key): ?array
    {
        $features = $this->features();

        return $features[$key] ?? null;
    }

    public function isPaymentFeature(?string $feature): bool
    {
        if ($feature === null) {
            return false;
        }

        return (bool) ($this->feature($feature)['payment'] ?? false);
    }

    /**
     * HTTP method → matrix action (POST = create, PUT/PATCH = edit, DELETE = delete).
     */
    public function actionForMethod(string $method): string
    {
        return match (strtoupper($method)) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'view',
        };
    }

    public function allows(?User $user, string $feature, string $action = 'view'): bool
    {
        if (! $user) {
            return false;
        }

        $action = strtolower(trim($action));

        if (! in_array($action, self::ACTIONS, true)) {
            $action = 'view';
        }

        if ($this->feature($feature) === null) {
            return false;
        }

        $column = 'can_'.$action;

        $override = $this->overrideRow((int) $user->user_id, $feature);

        if ($override !== null) {
            return (bool) $override->{$column};
        }

        $roleId = $user->role_id !== null ? (int) $user->role_id : null;

        if ($roleId !== null) {
            $cell = $this->roleRow($roleId, $feature);

            if ($cell !== null) {
                return (bool) $cell->{$column};
            }
        }

        return $this->legacyAllows($user, $feature);
    }

    /**
     * Effective permission map for the sidebar / views. Two queries in total
     * (the role matrix rows + the user's override rows) instead of two per
     * feature, because the sidebar checks every menu entry.
     *
     * @return array<string, array{view: bool, create: bool, edit: bool, delete: bool}>
     */
    public function effectiveFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $roleRows = [];
        $roleId = $user->role_id !== null ? (int) $user->role_id : null;

        if ($roleId !== null) {
            try {
                $roleRows = RoleFeaturePermission::query()
                    ->where('role_id', $roleId)
                    ->get()
                    ->keyBy(fn (RoleFeaturePermission $row) => (string) $row->feature_key)
                    ->all();
            } catch (\Throwable) {
                $roleRows = [];
            }
        }

        $overrideRows = $this->overridesFor((int) $user->user_id);

        $effective = [];

        foreach (array_keys($this->features()) as $feature) {
            foreach (self::ACTIONS as $action) {
                $column = 'can_'.$action;

                if (isset($overrideRows[$feature])) {
                    $effective[$feature][$action] = (bool) $overrideRows[$feature][$action];
                } elseif (isset($roleRows[$feature])) {
                    $effective[$feature][$action] = (bool) $roleRows[$feature]->{$column};
                } else {
                    $effective[$feature][$action] = $this->legacyAllows($user, $feature);
                }
            }
        }

        return $effective;
    }

    /**
     * Role matrix for the Admin checkbox grid.
     *
     * @return array<int, array<string, array{view: bool, create: bool, edit: bool, delete: bool}>>
     */
    public function matrix(): array
    {
        $matrix = [];

        foreach (Role::query()->orderBy('role_id')->get() as $role) {
            $matrix[(int) $role->role_id] = [];

            foreach (array_keys($this->features()) as $feature) {
                $matrix[(int) $role->role_id][$feature] = [
                    'view' => false,
                    'create' => false,
                    'edit' => false,
                    'delete' => false,
                ];
            }
        }

        foreach (RoleFeaturePermission::query()->get() as $row) {
            $roleId = (int) $row->role_id;

            if (! isset($matrix[$roleId]) || ! array_key_exists((string) $row->feature_key, $matrix[$roleId])) {
                continue;
            }

            $matrix[$roleId][(string) $row->feature_key] = [
                'view' => (bool) $row->can_view,
                'create' => (bool) $row->can_create,
                'edit' => (bool) $row->can_edit,
                'delete' => (bool) $row->can_delete,
            ];
        }

        return $matrix;
    }

    /**
     * Per-user overrides (feature => actions) for the override screen.
     *
     * @return array<string, array{view: bool, create: bool, edit: bool, delete: bool}>
     */
    public function overridesFor(int $userId): array
    {
        $overrides = [];

        try {
            $rows = UserPermissionOverride::query()->where('user_id', $userId)->get();
        } catch (\Throwable) {
            // Table not migrated yet (fresh install) → no overrides.
            return $overrides;
        }

        foreach ($rows as $row) {
            $overrides[(string) $row->feature_key] = [
                'view' => (bool) $row->can_view,
                'create' => (bool) $row->can_create,
                'edit' => (bool) $row->can_edit,
                'delete' => (bool) $row->can_delete,
            ];
        }

        return $overrides;
    }

    /**
     * @param  array{view?: mixed, create?: mixed, edit?: mixed, delete?: mixed}  $actions
     */
    public function setRoleCell(int $roleId, string $feature, array $actions, ?int $updatedBy = null): RoleFeaturePermission
    {
        $this->assertFeature($feature);

        return RoleFeaturePermission::query()->updateOrCreate(
            ['role_id' => $roleId, 'feature_key' => $feature],
            [
                'can_view' => (bool) ($actions['view'] ?? false),
                'can_create' => (bool) ($actions['create'] ?? false),
                'can_edit' => (bool) ($actions['edit'] ?? false),
                'can_delete' => (bool) ($actions['delete'] ?? false),
                'updated_by' => $updatedBy,
            ]
        );
    }

    /**
     * @param  array{view?: mixed, create?: mixed, edit?: mixed, delete?: mixed}  $actions
     */
    public function setUserOverride(int $userId, string $feature, array $actions, ?int $updatedBy = null): UserPermissionOverride
    {
        $this->assertFeature($feature);

        return UserPermissionOverride::query()->updateOrCreate(
            ['user_id' => $userId, 'feature_key' => $feature],
            [
                'can_view' => (bool) ($actions['view'] ?? false),
                'can_create' => (bool) ($actions['create'] ?? false),
                'can_edit' => (bool) ($actions['edit'] ?? false),
                'can_delete' => (bool) ($actions['delete'] ?? false),
                'updated_by' => $updatedBy,
            ]
        );
    }

    public function removeUserOverride(int $userId, string $feature): void
    {
        UserPermissionOverride::query()
            ->where('user_id', $userId)
            ->where('feature_key', $feature)
            ->delete();
    }

    /**
     * Replaces the whole override set of a user in one transaction.
     *
     * @param  array<string, array{view?: mixed, create?: mixed, edit?: mixed, delete?: mixed}>  $overrides
     */
    public function syncUserOverrides(int $userId, array $overrides, ?int $updatedBy = null): void
    {
        DB::transaction(function () use ($userId, $overrides, $updatedBy) {
            UserPermissionOverride::query()->where('user_id', $userId)->delete();

            foreach ($overrides as $feature => $actions) {
                if ($this->feature((string) $feature) === null) {
                    continue;
                }

                $this->setUserOverride($userId, (string) $feature, $actions, $updatedBy);
            }
        });
    }

    private function assertFeature(string $feature): void
    {
        if ($this->feature($feature) === null) {
            throw new \InvalidArgumentException('Unknown feature: '.$feature);
        }
    }

    private function roleRow(int $roleId, string $feature): ?RoleFeaturePermission
    {
        try {
            return RoleFeaturePermission::query()
                ->where('role_id', $roleId)
                ->where('feature_key', $feature)
                ->first();
        } catch (\Throwable) {
            // Table not migrated yet (fresh install) → fall back to config.
            return null;
        }
    }

    private function overrideRow(int $userId, string $feature): ?UserPermissionOverride
    {
        try {
            return UserPermissionOverride::query()
                ->where('user_id', $userId)
                ->where('feature_key', $feature)
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Pre-matrix behaviour: the role's legacy module list decides.
     */
    private function legacyAllows(User $user, string $feature): bool
    {
        $module = (string) ($this->feature($feature)['module'] ?? $feature);

        return $user->canViewModule($module);
    }
}
