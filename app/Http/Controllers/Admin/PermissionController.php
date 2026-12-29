<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\PermissionService;
use App\Services\Tuition\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin → Permissions:
 *   • checkbox matrix of roles x features with View / Create / Edit / Delete
 *   • add more roles (Admin can add more)
 *   • override permissions for an individual user
 *
 * Every change is written to audit_logs. The matrix is enforced on the server
 * by the `permission` middleware (EnsureFeaturePermission); a student feature
 * additionally needs an active payment.
 */
class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): \Illuminate\Http\Response
    {
        return response()->view('layouts.admin.permissions', [
            'roles' => Role::query()->orderBy('role_id')->get(),
            'features' => $this->permissions->features(),
            'actions' => PermissionService::ACTIONS,
            'matrix' => $this->permissions->matrix(),
            'users' => User::query()->with('role')->orderBy('username')->get(['user_id', 'username', 'email', 'role_id']),
        ]);
    }

    public function saveMatrix(Request $request): RedirectResponse
    {
        $roleNames = Role::query()->pluck('role_name', 'role_id')->all();
        $userId = $this->userId();
        $changed = [];

        // Only the cells actually present in the request are written, so a
        // partial post can never wipe a role that was not part of the form.
        foreach ((array) $request->input('matrix', []) as $roleId => $features) {
            if (! isset($roleNames[$roleId]) || ! is_array($features)) {
                continue;
            }

            foreach ($features as $feature => $input) {
                if (! is_array($input) || $this->permissions->feature((string) $feature) === null) {
                    continue;
                }

                $actions = [
                    'view' => ! empty($input['view']),
                    'create' => ! empty($input['create']),
                    'edit' => ! empty($input['edit']),
                    'delete' => ! empty($input['delete']),
                ];

                $this->permissions->setRoleCell((int) $roleId, (string) $feature, $actions, $userId);
                $changed[(string) $roleNames[$roleId]][(string) $feature] = $actions;
            }
        }

        $this->audit->log('permissions.matrix_updated', 'role_feature_permissions', null, [
            'roles' => $changed,
        ], $userId);

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'បានរក្សាទុកសិទ្ធិតាមតួនាទីដោយជោគជ័យ។ (Role permission matrix saved.)');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role_name' => ['required', 'string', 'max:50', 'unique:roles,role_name'],
            'role_code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role = Role::query()->create([
            'role_name' => trim((string) $validated['role_name']),
            'role_code' => $validated['role_code'] !== null ? strtoupper(trim((string) $validated['role_code'])) : null,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        $this->audit->log('permissions.role_created', 'roles', (int) $role->role_id, [
            'role_name' => $role->role_name,
            'role_code' => $role->role_code,
        ], $this->userId());

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', 'បានបង្កើតតួនាទីថ្មី។ សូមធីកសិទ្ធិនៅក្នុងតារាង។ (Role created — tick its permissions in the matrix.)');
    }

    public function userOverrides(User $user): \Illuminate\Http\Response
    {
        $user->loadMissing('role');

        return response()->view('layouts.admin.user-permissions', [
            'user' => $user,
            'features' => $this->permissions->features(),
            'actions' => PermissionService::ACTIONS,
            'overrides' => $this->permissions->overridesFor((int) $user->user_id),
            'roleMatrix' => $this->permissions->matrix()[(int) $user->role_id] ?? [],
            'effective' => $this->permissions->effectiveFor($user),
        ]);
    }

    public function saveUserOverrides(Request $request, User $user): RedirectResponse
    {
        $features = array_keys($this->permissions->features());
        $overrides = [];

        foreach ($features as $feature) {
            $input = (array) $request->input("overrides.{$feature}", []);

            if (empty($input['enabled'])) {
                continue;
            }

            $overrides[$feature] = [
                'view' => ! empty($input['view']),
                'create' => ! empty($input['create']),
                'edit' => ! empty($input['edit']),
                'delete' => ! empty($input['delete']),
            ];
        }

        $this->permissions->syncUserOverrides((int) $user->user_id, $overrides, $this->userId());

        $this->audit->log('permissions.user_overrides_updated', 'user_permission_overrides', (int) $user->user_id, [
            'username' => $user->username,
            'overrides' => $overrides,
        ], $this->userId());

        return redirect()
            ->route('admin.permissions.user', ['user' => $user->user_id])
            ->with('success', 'បានរក្សាទុកសិទ្ធិផ្ទាល់ខ្លួនរបស់អ្នកប្រើ។ (User permission overrides saved.)');
    }

    private function userId(): ?int
    {
        return Auth::id() !== null ? (int) Auth::id() : null;
    }
}
