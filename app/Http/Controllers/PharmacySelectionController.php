<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class PharmacySelectionController extends Controller
{
    /**
     * Determine whether the authenticated user is a Super Admin.
     */
    private function isSuperAdmin($user): bool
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
     * Get pharmacies available to the authenticated user.
     */
    private function availablePharmacies($user)
    {
        if ($this->isSuperAdmin($user)) {
            return Pharmacy::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        return $user->pharmacies()
            ->where('pharmacies.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('pharmacies.name')
            ->get();
    }

    /**
     * Display pharmacies available to the authenticated user.
     */
    public function index(Request $request)
    {
        $pharmacies = $this->availablePharmacies(
            $request->user()
        );

        if ($pharmacies->isEmpty()) {
            app(PermissionRegistrar::class)
                ->setPermissionsTeamId(null);

            abort(403, 'You do not have access to an active pharmacy.');
        }

        // Automatically select if only one pharmacy is available.
        if ($pharmacies->count() === 1) {
            $pharmacy = $pharmacies->first();

            $request->session()->put(
                'active_pharmacy_id',
                $pharmacy->id
            );

            $this->setActiveTeam($request, $pharmacy->id);

            return redirect()->route('dashboard');
        }

        // No team should remain active while the user is selecting.
        app(PermissionRegistrar::class)
            ->setPermissionsTeamId(null);

        return view('pharmacies.select', compact('pharmacies'));
    }

    /**
     * Save the selected pharmacy in the user's session.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pharmacy_id' => [
                'required',
                'integer',
                'exists:pharmacies,id',
            ],
        ]);

        // Verify that the pharmacy is available to this user.
        $pharmacy = $this->availablePharmacies(
            $request->user()
        )->firstWhere(
            'id',
            (int) $validated['pharmacy_id']
        );

        if (!$pharmacy) {
            return back()->withErrors([
                'pharmacy_id' => 'You are not authorized to access this pharmacy.',
            ]);
        }

        $request->session()->put(
            'active_pharmacy_id',
            $pharmacy->id
        );

        $this->setActiveTeam($request, $pharmacy->id);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Pharmacy selected successfully.');
    }

    /**
     * Set the active Spatie team and clear previously loaded relations.
     */
    private function setActiveTeam(Request $request, int $pharmacyId): void
    {
        app(PermissionRegistrar::class)
            ->setPermissionsTeamId($pharmacyId);

        $request->user()
            ->unsetRelation('roles')
            ->unsetRelation('permissions');
    }
}
