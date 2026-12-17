<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\User;


return 
    DB::transaction(function () {

    // 1. Verify existing roles.
    $roles = DB::table('roles')
        ->where('guard_name', 'web')
        ->whereIn('name', ['admin', 'pharmacist', 'cashier'])
        ->get()
        ->keyBy('name');

    if ($roles->count() !== 3) {
        throw new Exception('Expected existing roles were not found.');
    }

    $adminRoleId = $roles['admin']->id;
    $pharmacistRoleId = $roles['pharmacist']->id;
    $cashierRoleId = $roles['cashier']->id;

    // 2. Verify the existing user-role assignments.
    $expectedAssignments = [
        1 => $pharmacistRoleId,
        3 => $adminRoleId,
        6 => $cashierRoleId,
        7 => $pharmacistRoleId,
    ];

    foreach ($expectedAssignments as $userId => $roleId) {
        $exists = DB::table('model_has_roles')
            ->where('model_type', App\Models\User::class)
            ->where('model_id', $userId)
            ->where('role_id', $roleId)
            ->exists();

        if (! $exists) {
            throw new Exception("Unexpected role assignment for user {$userId}.");
        }
    }

    // 3. Verify Main Pharmacy assignment for Admin User.
    $mainMembership = DB::table('pharmacy_user')
        ->where('user_id', 3)
        ->where('pharmacy_id', 2)
        ->exists();

    if (! $mainMembership) {
        throw new Exception('Admin User is not assigned to Main Pharmacy.');
    }

    // 4. Retrieve all active pharmacies.
    $pharmacyIds = DB::table('pharmacies')
        ->where('is_active', true)
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->all();

    if (! in_array(2, $pharmacyIds) || ! in_array(3, $pharmacyIds)) {
        throw new Exception('Expected Main or Test Pharmacy is not active.');
    }

    // 5. Convert existing roles to pharmacy-specific roles.
    DB::table('roles')
        ->where('id', $adminRoleId)
        ->update([
            'name' => 'pharmacy-admin',
            'team_id' => 2,
            'updated_at' => now(),
        ]);

    DB::table('roles')
        ->where('id', $pharmacistRoleId)
        ->update([
            'team_id' => 3,
            'updated_at' => now(),
        ]);

    DB::table('roles')
        ->where('id', $cashierRoleId)
        ->update([
            'team_id' => 2,
            'updated_at' => now(),
        ]);

    // 6. Correct existing user-role team assignments.
    DB::table('model_has_roles')
        ->where('role_id', $adminRoleId)
        ->update(['team_id' => 2]);

    DB::table('model_has_roles')
        ->where('role_id', $pharmacistRoleId)
        ->where('model_id', 7)
        ->update(['team_id' => 3]);

    DB::table('model_has_roles')
        ->where('role_id', $cashierRoleId)
        ->update(['team_id' => 2]);

    // 7. Remove System.Admin's old pharmacist assignment.
    DB::table('model_has_roles')
        ->where('model_type', App\Models\User::class)
        ->where('model_id', 1)
        ->delete();

    // 8. Create the global Super Admin role.
    $superAdminRoleId = DB::table('roles')->insertGetId([
        'name' => 'super-admin',
        'guard_name' => 'web',
        'team_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 9. Give Super Admin all existing permissions.
    $permissionIds = DB::table('permissions')
        ->where('guard_name', 'web')
        ->pluck('id');

    if ($permissionIds->isEmpty()) {
        throw new Exception('No permissions found.');
    }

    foreach ($permissionIds as $permissionId) {
        DB::table('role_has_permissions')->insert([
            'permission_id' => $permissionId,
            'role_id' => $superAdminRoleId,
        ]);
    }

    // 10. Assign Super Admin to every active pharmacy team.
    foreach ($pharmacyIds as $pharmacyId) {
        DB::table('model_has_roles')->insert([
            'team_id' => $pharmacyId,
            'role_id' => $superAdminRoleId,
            'model_type' => App\Models\User::class,
            'model_id' => 1,
        ]);
    }

    // 11. Remove System.Admin from the pharmacy_user pivot.
    DB::table('pharmacy_user')
        ->where('user_id', 1)
        ->delete();

    // 12. Remove Admin User from Test Pharmacy.
    DB::table('pharmacy_user')
        ->where('user_id', 3)
        ->where('pharmacy_id', '<>', 2)
        ->delete();

    // 13. Clear Spatie's cached permissions.
    app(\Spatie\Permission\PermissionRegistrar::class)
        ->forgetCachedPermissions();

    return 'Role conversion completed successfully.';
});



