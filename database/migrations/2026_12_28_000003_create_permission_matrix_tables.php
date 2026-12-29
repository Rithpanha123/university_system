<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permission panel storage:
     *  - role_feature_permissions   : the Admin checkbox matrix (roles x features
     *    with View / Create / Edit / Delete).
     *  - user_permission_overrides  : per-user override that wins over the role
     *    matrix for that single user and feature.
     *
     * Existing roles are seeded from config/permissions.php so the application
     * behaves exactly as before until an Admin edits the matrix.
     */
    public function up(): void
    {
        if (! Schema::hasTable('role_feature_permissions')) {
            Schema::create('role_feature_permissions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('role_id');
                $table->string('feature_key', 60);
                $table->boolean('can_view')->default(false);
                $table->boolean('can_create')->default(false);
                $table->boolean('can_edit')->default(false);
                $table->boolean('can_delete')->default(false);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['role_id', 'feature_key'], 'role_feature_permissions_unique');
            });
        }

        if (! Schema::hasTable('user_permission_overrides')) {
            Schema::create('user_permission_overrides', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('user_id');
                $table->string('feature_key', 60);
                $table->boolean('can_view')->default(false);
                $table->boolean('can_create')->default(false);
                $table->boolean('can_edit')->default(false);
                $table->boolean('can_delete')->default(false);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'feature_key'], 'user_permission_overrides_unique');
            });
        }

        $this->seedDefaults();
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permission_overrides');
        Schema::dropIfExists('role_feature_permissions');
    }

    /**
     * Seeds every existing role with the permissions it already had through
     * config/permissions.php (module list → view/create/edit; delete = Admin).
     */
    private function seedDefaults(): void
    {
        $features = (array) config('permissions.features', []);

        if ($features === [] || ! Schema::hasTable('roles')) {
            return;
        }

        $aliases = (array) config('permissions.role_aliases', []);
        $now = now();

        foreach (DB::table('roles')->get(['role_id', 'role_name', 'role_code']) as $role) {
            $identifiers = array_values(array_filter(array_map(
                fn ($value) => mb_strtolower(trim((string) $value)),
                [$role->role_name ?? null, $role->role_code ?? null]
            )));

            $roleKey = null;

            foreach ($aliases as $key => $roleAliases) {
                $candidates = array_map(
                    fn ($value) => mb_strtolower(trim((string) $value)),
                    array_merge([$key], (array) $roleAliases)
                );

                if (array_intersect($identifiers, $candidates) !== []) {
                    $roleKey = $key;
                    break;
                }
            }

            if ($roleKey === null) {
                // Unknown/new roles start empty in the matrix; the runtime falls
                // back to config until an Admin ticks their checkboxes.
                continue;
            }

            $modules = (array) config("permissions.{$roleKey}.modules", []);
            $isAdmin = in_array('*', $modules, true);

            foreach ($features as $key => $feature) {
                $module = (string) ($feature['module'] ?? $key);
                $view = $isAdmin || in_array($module, $modules, true);

                $exists = DB::table('role_feature_permissions')
                    ->where('role_id', $role->role_id)
                    ->where('feature_key', $key)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('role_feature_permissions')->insert([
                    'role_id' => $role->role_id,
                    'feature_key' => $key,
                    'can_view' => $view,
                    'can_create' => $view,
                    'can_edit' => $view,
                    'can_delete' => $isAdmin,
                    'updated_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
