<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bat tinh nang teams cua spatie/laravel-permission, team = don vi (org_unit_id).
 * Dua tren stub add_teams_fields cua thu vien.
 *
 * Tren database moi, create_permission_tables da tao san cot nay (vi config teams = true),
 * nen migration nay chi chay tren database tao truoc khi bat teams.
 * Vai tro da gan tu truoc (vd super_admin cua chu) duoc chuyen ve don vi goc.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $key = config('permission.column_names.team_foreign_key');
        $morphKey = config('permission.column_names.model_morph_key');
        $rootId = (int) DB::table('org_units')->whereNull('parent_id')->value('id');

        if (! Schema::hasColumn($tables['roles'], $key)) {
            Schema::table($tables['roles'], function (Blueprint $table) use ($key) {
                $table->unsignedBigInteger($key)->nullable()->after('id');
                $table->index($key, 'roles_team_foreign_key_index');
                $table->dropUnique('roles_name_guard_name_unique');
                $table->unique([$key, 'name', 'guard_name']);
            });
        }

        foreach (['model_has_permissions' => 'permission_id', 'model_has_roles' => 'role_id'] as $pivot => $pivotKey) {
            if (Schema::hasColumn($tables[$pivot], $key)) {
                continue;
            }

            $foreignTable = $pivotKey === 'role_id' ? $tables['roles'] : $tables['permissions'];
            $primaryName = $pivot === 'model_has_roles'
                ? 'model_has_roles_role_model_type_primary'
                : 'model_has_permissions_permission_model_type_primary';

            Schema::table($tables[$pivot], function (Blueprint $table) use ($key, $pivot, $pivotKey, $foreignTable, $morphKey, $primaryName, $rootId) {
                $table->unsignedBigInteger($key)->default($rootId);
                $table->index($key, "{$pivot}_team_foreign_key_index");

                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign([$pivotKey]);
                }

                $table->dropPrimary();
                $table->primary([$key, $pivotKey, $morphKey, 'model_type'], $primaryName);

                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign($pivotKey)->references('id')->on($foreignTable)->cascadeOnDelete();
                }
            });
        }

        app('cache')
            ->store(config('permission.cache.store') !== 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        // Khong ho tro quay lai: tat teams se lam mat thong tin "lam o dau" cua moi phan cong.
    }
};
