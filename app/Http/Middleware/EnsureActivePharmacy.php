<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePharmacy
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Get pharmacies assigned to this user
        // Both pharmacy and membership must be active.
        $pharmacies = $user->pharmacies()
            ->where('pharmacies.is_active', true)
            ->wherePivot('is_active', true)
            ->get();

        if ($pharmacies->isEmpty()) {
            abort(403, 'You do not have access to an active pharmacy.');
        }

        // Check the currently selected pharmacy
        $selectedPharmacyId = $request->session()->get('active_pharmacy_id');

        $selectedPharmacy = $pharmacies->firstWhere(
            'id',
            (int) $selectedPharmacyId
        );

        // If the selected pharmacy is invalid, clear it.
        if (!$selectedPharmacy) {
            $request->session()->forget('active_pharmacy_id');
        }

        // Automatically select the pharmacy if the user has only one.
        if (!$selectedPharmacy && $pharmacies->count() === 1) {
            $selectedPharmacy = $pharmacies->first();

            $request->session()->put(
                'active_pharmacy_id',
                $selectedPharmacy->id
            );
        }

        // Multiple pharmacies require the user to select one.
        if (!$selectedPharmacy) {
            return redirect()->route('pharmacies.select');
        }

        // Make the selected pharmacy available during this request.
        $request->attributes->set('activePharmacy', $selectedPharmacy);

        return $next($request);
    }
}
