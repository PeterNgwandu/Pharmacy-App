<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PharmacyUserAssignmentController extends Controller
{
    /**
     * Display users assigned to a pharmacy.
     */
    public function index(Pharmacy $pharmacy)
    {
        $assignedUsers = $pharmacy->users()
            ->with('roles')
            ->orderBy('users.name')
            ->paginate(10);

        // Only users who do not belong to ANY pharmacy.
        $availableUsers = User::query()
            ->whereDoesntHave('pharmacies')
            ->orderBy('name')
            ->get();

        return view('pharmacies.users.index', compact(
            'pharmacy',
            'assignedUsers',
            'availableUsers'
        ));
    }

    /**
     * Assign an unassigned user to a pharmacy.
     */
    public function store(Request $request, Pharmacy $pharmacy)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ]);

        DB::transaction(function () use ($validated, $pharmacy) {

            // Lock and recheck to prevent assignment to multiple pharmacies.
            $user = User::query()
                ->whereKey($validated['user_id'])
                ->whereDoesntHave('pharmacies')
                ->lockForUpdate()
                ->firstOrFail();

            $pharmacy->users()->attach($user->id, [
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('pharmacies.users.index', $pharmacy)
            ->with('success', 'User assigned to pharmacy successfully.');
    }

    /**
     * Activate or deactivate a user's pharmacy access.
     */
    public function toggleStatus(Pharmacy $pharmacy, User $user)
    {
        $assignedUser = $pharmacy->users()
            ->where('users.id', $user->id)
            ->firstOrFail();

        $newStatus = ! $assignedUser->pivot->is_active;

        $pharmacy->users()->updateExistingPivot($user->id, [
            'is_active' => $newStatus,
        ]);

        return redirect()
            ->route('pharmacies.users.index', $pharmacy)
            ->with(
                'success',
                $newStatus
                    ? 'User pharmacy access activated successfully.'
                    : 'User pharmacy access deactivated successfully.'
            );
    }

    /**
     * Remove a user from a pharmacy.
     */
    public function destroy(Pharmacy $pharmacy, User $user)
    {
        $assignedUser = $pharmacy->users()
            ->where('users.id', $user->id)
            ->exists();

        if (! $assignedUser) {
            abort(404, 'User is not assigned to this pharmacy.');
        }

        $pharmacy->users()->detach($user->id);

        return redirect()
            ->route('pharmacies.users.index', $pharmacy)
            ->with('success', 'User removed from pharmacy successfully.');
    }
}
