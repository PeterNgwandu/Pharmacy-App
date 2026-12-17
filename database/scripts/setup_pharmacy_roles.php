<?php

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

$registrar = app(PermissionRegistrar::class);

$templates = [
    'pharmacy-admin' => 2,
    'pharmacist' => 3,
    'cashier' => 2,
];

try {

    DB::transaction(function () use ($templates, $registrar) {

        $pharmacies = DB::table('pharmacies')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($pharmacies->isEmpty()) {
            throw new RuntimeException('No active pharmacies found.');
        }

        foreach ($templates as $roleName => $templatePharmacyId) {

            $template = DB::table('roles')
                ->where('name', $roleName)
                ->where('team_id', $templatePharmacyId)
                ->where('guard_name', 'web')
                ->first();

            if (!$template) {
                throw new RuntimeException(
                    "Template role {$roleName} was not found."
                );
            }
        }

        foreach ($pharmacies as $pharmacy) {

            $registrar->setPermissionsTeamId($pharmacy->id);

            foreach ($templates as $roleName => $templatePharmacyId) {

                $template = DB::table('roles')
                    ->where('name', $roleName)
                    ->where('team_id', $templatePharmacyId)
                    ->where('guard_name', 'web')
                    ->first();

                $role = Role::firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'team_id' => $pharmacy->id,
                ]);

                $permissionIds = DB::table('role_has_permissions')
                    ->where('role_id', $template->id)
                    ->pluck('permission_id');

                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permissionId,
                        'role_id' => $role->id,
                    ]);
                }

                echo "Verified {$roleName} for {$pharmacy->name}\n";
            }
        }
    });

    $registrar->forgetCachedPermissions();

    echo "\nSUCCESS: Pharmacy roles and permissions configured.\n";

} catch (Throwable $e) {

    echo "\nERROR: " . $e->getMessage() . "\n";

    throw $e;

} finally {

    $registrar->setPermissionsTeamId(null);
}
