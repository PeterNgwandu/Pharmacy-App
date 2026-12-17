<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:edit users'])
            ->only(['edit', 'update']);

        $this->middleware(['permission:create users'])
            ->only(['create', 'store']);
    }

    /**
     * Get the currently active pharmacy.
     */
    private function activePharmacy(Request $request): Pharmacy
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless(
            $pharmacy instanceof Pharmacy,
            403,
            'No active pharmacy selected.'
        );

        return $pharmacy;
    }

    /**
     * Set the active Spatie team to the selected pharmacy.
     */
    private function setActiveTeam(Request $request, Pharmacy $pharmacy): void
    {
        app(PermissionRegistrar::class)
            ->setPermissionsTeamId($pharmacy->id);

        $request->user()
            ->unsetRelation('roles')
            ->unsetRelation('permissions');
    }

    /**
     * Determine whether the authenticated user is a Super Admin.
     */
    private function isSuperAdmin(User $user): bool
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $user->getMorphClass())
            ->where('model_has_roles.model_id', $user->id)
            ->where('roles.name', 'super-admin')
            ->whereNull('roles.team_id')
            ->exists();
    }

    /**
     * Return the roles this user is allowed to assign
     * within the active pharmacy.
     */
    private function availableRoles(Request $request, Pharmacy $pharmacy)
    {
        $this->setActiveTeam($request, $pharmacy);

        $allowedRoleNames = $this->isSuperAdmin($request->user())
            ? ['pharmacy-admin', 'pharmacist', 'cashier']
            : ['pharmacist', 'cashier'];

        return Role::query()
            ->where('team_id', $pharmacy->id)
            ->where('guard_name', 'web')
            ->whereIn('name', $allowedRoleNames)
            ->orderBy('name')
            ->get();
    }

    /**
     * Validate that the selected role is available
     * to the current user in the active pharmacy.
     */
    private function validateRole(
        Request $request,
        Pharmacy $pharmacy,
        string $roleName
    ): Role {
        $role = $this->availableRoles($request, $pharmacy)
            ->firstWhere('name', $roleName);

        abort_unless(
            $role,
            403,
            'You are not authorized to assign this role.'
        );

        return $role;
    }

    /**
     * Find a user belonging to the active pharmacy.
     */
    private function findPharmacyUser(
        Request $request,
        User $user
    ): User {
        $pharmacy = $this->activePharmacy($request);

        $this->setActiveTeam($request, $pharmacy);

        $pharmacyUser = $pharmacy->users()
            ->where('users.id', $user->id)
            ->firstOrFail();

        $pharmacyUser->unsetRelation('roles');
        $pharmacyUser->unsetRelation('permissions');
        $pharmacyUser->load('roles');

        return $pharmacyUser;
    }

    /**
     * Ensure the current user is allowed to manage the target user.
     */
    private function authorizeTargetUser(
        Request $request,
        User $user
    ): void {
        $pharmacy = $this->activePharmacy($request);

        // Super Admin can manage users in the selected pharmacy.
        if ($this->isSuperAdmin($request->user())) {
            return;
        }

        // Pharmacy Admin can manage Pharmacists and Cashiers only.
        $hasManageableRole = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $user->getMorphClass())
            ->where('model_has_roles.model_id', $user->id)
            ->where('model_has_roles.team_id', $pharmacy->id)
            ->where('roles.team_id', $pharmacy->id)
            ->whereIn('roles.name', ['pharmacist', 'cashier'])
            ->exists();

        abort_unless(
            $hasManageableRole,
            403,
            'You are not authorized to manage this user.'
        );
    }

    /**
     * Display users belonging to the active pharmacy.
     */
    public function index(Request $request)
    {
        $pharmacy = $this->activePharmacy($request);

        $this->setActiveTeam($request, $pharmacy);

        $users = $pharmacy->users()
            ->whereNotNull('users.username')
            ->with('roles')
            ->orderBy('users.name')
            ->get();

        return view('users.index', compact('users'));
    }

    /**
     * Show the user creation form.
     */
    public function create(Request $request)
    {
        $pharmacy = $this->activePharmacy($request);

        $roles = $this->availableRoles($request, $pharmacy);

        // dd([
        //     'user' => $request->user()->name,
        //     'is_super_admin' => $this->isSuperAdmin($request->user()),
        //     'active_pharmacy_id' => $pharmacy->id,
        //     'spatie_team_id' => app(PermissionRegistrar::class)
        //         ->getPermissionsTeamId(),
        //     'roles' => $roles->pluck('name'),
        //     'role_count' => $roles->count(),
        // ]);

        return view('users.create', compact('roles'));
    }

    /**
     * Create a user and assign them to the active pharmacy.
     */
    public function store(Request $request): RedirectResponse
    {
        $pharmacy = $this->activePharmacy($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:users,name',
            ],
            'username' => [
                'required',
                'string',
                'max:255',
                'unique:users,username',
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],
            'role' => [
                'required',
                'string',
            ],
        ]);

        // Confirm that the selected role belongs to this pharmacy
        // and that the current user is allowed to assign it.
        $role = $this->validateRole(
            $request,
            $pharmacy,
            $validated['role']
        );

        DB::transaction(function () use ($validated, $pharmacy, $role) {

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            // Automatically verify the new user's email.
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            // Assign the pharmacy-specific role.
            $user->assignRole($role);

            // Associate the user with the active pharmacy.
            $pharmacy->users()->attach($user->id, [
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                'User created and assigned to this pharmacy successfully.'
            );
    }

    /**
     * Show the edit form.
     */
    public function edit(Request $request, User $user)
    {
        $pharmacy = $this->activePharmacy($request);

        $user = $this->findPharmacyUser($request, $user);

        $this->authorizeTargetUser($request, $user);

        $roles = $this->availableRoles($request, $pharmacy);

        $userRole = $user->roles
            ->pluck('name')
            ->first();

        return view('users.edit', compact(
            'user',
            'roles',
            'userRole'
        ));
    }

    /**
     * Update a user belonging to the active pharmacy.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $pharmacy = $this->activePharmacy($request);

        $user = $this->findPharmacyUser($request, $user);

        $this->authorizeTargetUser($request, $user);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'name')->ignore($user->id),
            ],
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => [
                'required',
                'string',
            ],
            'password' => [
                'nullable',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        // Validate the new role against the active pharmacy.
        $role = $this->validateRole(
            $request,
            $pharmacy,
            $validated['role']
        );

        DB::transaction(function () use ($user, $validated, $role) {

            $user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
            ]);

            if (!empty($validated['password'])) {
                $user->update([
                    'password' => Hash::make($validated['password']),
                ]);
            }

            // Replace the user's pharmacy-specific role.
            $user->unsetRelation('roles');
            $user->syncRoles([$role]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User details updated successfully.');
    }

    /**
     * Delete a user belonging to the active pharmacy.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $pharmacy = $this->activePharmacy($request);

        $user = $this->findPharmacyUser($request, $user);

        $this->authorizeTargetUser($request, $user);

        if ($request->user()->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot delete yourself.');
        }

        DB::transaction(function () use ($pharmacy, $user) {

            // Remove the pharmacy membership before deleting the user.
            $pharmacy->users()->detach($user->id);

            $user->delete();
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}
