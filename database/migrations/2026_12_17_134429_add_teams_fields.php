<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $teams = config('permission.teams');
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');

        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $teamForeignKey = $columnNames['team_foreign_key'];

        if (! $teams) {
            return;
        }

        if (empty($tableNames)) {
            throw new \Exception(
                'Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.'
            );
        }

        if (empty($teamForeignKey)) {
            throw new \Exception(
                'Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.'
            );
        }

        /*
         * Add team_id to roles.
         * NULL represents a global role, such as super-admin.
         */
        if (! Schema::hasColumn($tableNames['roles'], $teamForeignKey)) {
            Schema::table($tableNames['roles'], function (Blueprint $table) use ($teamForeignKey) {
                $table->unsignedBigInteger($teamForeignKey)
                    ->nullable()
                    ->after('id');

                $table->index(
                    $teamForeignKey,
                    'roles_team_foreign_key_index'
                );

                $table->dropUnique('roles_name_guard_name_unique');

                $table->unique([
                    $teamForeignKey,
                    'name',
                    'guard_name',
                ]);
            });
        }

        /*
         * Add team_id to model_has_permissions.
         * The default is temporary for existing records.
         */
        if (! Schema::hasColumn($tableNames['model_has_permissions'], $teamForeignKey)) {
            Schema::table($tableNames['model_has_permissions'], function (Blueprint $table) use (
                $tableNames,
                $teamForeignKey,
                $pivotPermission,
                $columnNames
            ) {
                $table->unsignedBigInteger($teamForeignKey)->default(1);

                $table->index(
                    $teamForeignKey,
                    'model_has_permissions_team_foreign_key_index'
                );

                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign([$pivotPermission]);
                }

                $table->dropPrimary();

                $table->primary([
                    $teamForeignKey,
                    $pivotPermission,
                    $columnNames['model_morph_key'],
                    'model_type',
                ], 'model_has_permissions_permission_model_type_primary');

                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign($pivotPermission)
                        ->references('id')
                        ->on($tableNames['permissions'])
                        ->onDelete('cascade');
                }
            });
        }

        /*
         * Add team_id to model_has_roles.
         * The default is temporary for existing records.
         */
        if (! Schema::hasColumn($tableNames['model_has_roles'], $teamForeignKey)) {
            Schema::table($tableNames['model_has_roles'], function (Blueprint $table) use (
                $tableNames,
                $teamForeignKey,
                $pivotRole,
                $columnNames
            ) {
                $table->unsignedBigInteger($teamForeignKey)->default(1);

                $table->index(
                    $teamForeignKey,
                    'model_has_roles_team_foreign_key_index'
                );

                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign([$pivotRole]);
                }

                $table->dropPrimary();

                $table->primary([
                    $teamForeignKey,
                    $pivotRole,
                    $columnNames['model_morph_key'],
                    'model_type',
                ], 'model_has_roles_role_model_type_primary');

                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign($pivotRole)
                        ->references('id')
                        ->on($tableNames['roles'])
                        ->onDelete('cascade');
                }
            });
        }

        app('cache')
            ->store(config('permission.cache.store') != 'default'
                ? config('permission.cache.store')
                : null)
            ->forget(config('permission.cache.key'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left empty.
    }
};
