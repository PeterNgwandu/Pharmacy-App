<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PharmacyVatSettingsController extends Controller
{
    private function activePharmacy(Request $request): Pharmacy
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        if (!$pharmacy instanceof Pharmacy) {
            abort(403, 'No active pharmacy selected.');
        }

        return $pharmacy;
    }

    public function edit(Request $request)
    {
        $pharmacy = $this->activePharmacy($request);

        return view('pharmacy.vat-settings', compact('pharmacy'));
    }

    public function update(Request $request)
    {
        $pharmacy = $this->activePharmacy($request);

        $validated = $request->validate([
            'is_vat_registered' => ['required', 'boolean'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'vat_pricing_mode' => [
                'required',
                Rule::in(['inclusive', 'exclusive']),
            ],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'vat_effective_from' => ['nullable', 'date'],
        ]);

        if (!$validated['is_vat_registered']) {
            $validated['vat_number'] = null;
        }

        $pharmacy->update($validated);

        return redirect()
            ->route('pharmacy.vat-settings.edit')
            ->with('success', 'VAT settings updated successfully.');
    }
}
