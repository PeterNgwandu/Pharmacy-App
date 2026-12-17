<?php

namespace App\Http\Middleware;

use App\Models\Pharmacy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePharmacy
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $permissionRegistrar = app(PermissionRegistrar::class);

        // Identify Super Admin independently of the currently selected team.
        $isSuperAdmin = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $user->getMorphClass())
            ->where('model_has_roles.model_id', $user->id)
            ->where('roles.name', 'super-admin')
            ->whereNull('roles.team_id')
            ->exists();

        // Super Admin can access every active pharmacy.
        if ($isSuperAdmin) {
            $pharmacies = Pharmacy::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        } else {
            // Other users can access only their active pharmacy memberships.
            $pharmacies = $user->pharmacies()
                ->where('pharmacies.is_active', true)
                ->wherePivot('is_active', true)
                ->orderBy('pharmacies.name')
                ->get();
        }

        if ($pharmacies->isEmpty()) {
            $permissionRegistrar->setPermissionsTeamId(null);

            abort(403, 'You do not have access to an active pharmacy.');
        }

        // Check the pharmacy currently selected in the session.
        $selectedPharmacyId = $request->session()->get('active_pharmacy_id');

        $selectedPharmacy = $pharmacies->firstWhere(
            'id',
            (int) $selectedPharmacyId
        );

        // Clear invalid or unauthorized selections.
        if (!$selectedPharmacy) {
            $request->session()->forget('active_pharmacy_id');
        }

        // Automatically select when only one pharmacy is available.
        if (!$selectedPharmacy && $pharmacies->count() === 1) {
            $selectedPharmacy = $pharmacies->first();

            $request->session()->put(
                'active_pharmacy_id',
                $selectedPharmacy->id
            );
        }

        // Require a selection when multiple pharmacies are available.
        if (!$selectedPharmacy) {
            $permissionRegistrar->setPermissionsTeamId(null);

            return redirect()->route('pharmacies.select');
        }

        // Set the active Spatie team before role/permission checks.
        $permissionRegistrar->setPermissionsTeamId(
            $selectedPharmacy->id
        );

        // Prevent previously loaded roles and permissions from leaking
        // across pharmacy/team contexts.
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        // Make the selected pharmacy available throughout this request.
        $request->attributes->set(
            'activePharmacy',
            $selectedPharmacy
        );

        return $next($request);
    }
}
