<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:edit users'])->only(['edit', 'update']);
        $this->middleware(['permission:create users'])->only(['create', 'store']);
    }

    /**
     * Get the currently active pharmacy.
     */
    private function activePharmacy(Request $request): Pharmacy
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy instanceof Pharmacy, 403, 'No active pharmacy selected.');

        return $pharmacy;
    }

    /**
     * Find a user belonging to the active pharmacy.
     */
    private function findPharmacyUser(
        Request $request,
        User $user
    ): User {
        return $this->activePharmacy($request)
            ->users()
            ->where('users.id', $user->id)
            ->firstOrFail();
    }

    /**
     * Display users belonging to the active pharmacy.
     */
    public function index(Request $request)
    {
        $pharmacy = $this->activePharmacy($request);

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
    public function create()
    {
        $roles = Role::all();

        return view('users.create', compact('roles'));
    }

    /**
     * Create a user and automatically assign them to the active pharmacy.
     */
    public function store(Request $request): RedirectResponse
    {
        $pharmacy = $this->activePharmacy($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'exists:roles,name'],
        ]);

        DB::transaction(function () use ($validated, $pharmacy) {

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            // Automatically verify the new user.
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            $user->assignRole($validated['role']);

            // Automatically associate user with the active pharmacy.
            $pharmacy->users()->attach($user->id, [
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'User created and assigned to this pharmacy successfully.');
    }

    /**
     * Show the edit form.
     */
    public function edit(Request $request, User $user)
    {
        $user = $this->findPharmacyUser($request, $user);

        $roles = Role::pluck('name', 'name');
        $userRole = $user->roles->pluck('name')->first();

        return view('users.edit', compact('user', 'roles', 'userRole'));
    }

    /**
     * Update a user belonging to the active pharmacy.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $user = $this->findPharmacyUser($request, $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name,' . $user->id],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,' . $user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role' => ['required', 'exists:roles,name'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'],
        ]);

        if ($request->filled('password')) {
            $request->validate([
                'password' => ['confirmed', Rules\Password::defaults()],
            ]);

            $user->update([
                'password' => Hash::make($request->password),
            ]);
        }

        $user->syncRoles([$validated['role']]);

        return redirect()
            ->route('users.index')
            ->with('success', 'User details updated successfully.');
    }

    /**
     * Delete a user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $user = $this->findPharmacyUser($request, $user);

        if (auth()->id() == $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'You cannot delete yourself.');
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}
