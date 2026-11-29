<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PharmacySelectionController extends Controller
{
    /**
     * Display pharmacies available to the authenticated user.
     */
    public function index(Request $request)
    {
        $pharmacies = $request->user()
            ->pharmacies()
            ->where('pharmacies.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('pharmacies.name')
            ->get();

        if ($pharmacies->isEmpty()) {
            abort(403, 'You do not have access to an active pharmacy.');
        }

        // Automatically select if there is only one pharmacy.
        if ($pharmacies->count() === 1) {
            $pharmacy = $pharmacies->first();

            $request->session()->put(
                'active_pharmacy_id',
                $pharmacy->id
            );

            return redirect()->route('dashboard');
        }

        return view('pharmacies.select', compact('pharmacies'));
    }

    /**
     * Save the selected pharmacy in the user's session.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pharmacy_id' => ['required', 'integer', 'exists:pharmacies,id'],
        ]);

        // Verify that the selected pharmacy belongs to this user
        // and that both the pharmacy and membership are active.
        $pharmacy = $request->user()
            ->pharmacies()
            ->where('pharmacies.id', $validated['pharmacy_id'])
            ->where('pharmacies.is_active', true)
            ->wherePivot('is_active', true)
            ->first();

        if (!$pharmacy) {
            return back()->withErrors([
                'pharmacy_id' => 'You are not authorized to access this pharmacy.',
            ]);
        }

        $request->session()->put(
            'active_pharmacy_id',
            $pharmacy->id
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Pharmacy selected successfully.');
    }
}
