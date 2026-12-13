<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PharmacyController extends Controller
{
    public function index()
    {
        $pharmacies = Pharmacy::query()
            ->withCount('users')
            ->orderBy('name')
            ->paginate(10);

        $totalPharmacies = Pharmacy::count();
        $activePharmacies = Pharmacy::where('is_active', true)->count();
        $vatRegisteredPharmacies = Pharmacy::where(
            'is_vat_registered',
            true
        )->count();

        return view('pharmacies.index', compact(
            'pharmacies',
            'totalPharmacies',
            'activePharmacies',
            'vatRegisteredPharmacies'
        ));
    }

    public function create()
    {
        return view('pharmacies.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:pharmacies,code'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],

            'is_vat_registered' => ['required', 'boolean'],
            'vat_number' => [
                'nullable',
                'string',
                'max:50',
                'required_if:is_vat_registered,1',
            ],
            'vat_rate' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
                'required_if:is_vat_registered,1',
            ],
            'vat_effective_from' => [
                'nullable',
                'date',
            ],
        ]);

        if (! $validated['is_vat_registered']) {
            $validated['vat_number'] = null;
            $validated['vat_rate'] = 18.00;
            $validated['vat_effective_from'] = null;
        }

        Pharmacy::create($validated);

        return redirect()
            ->route('pharmacies.index')
            ->with('success', 'Pharmacy created successfully.');
    }

    public function edit(Pharmacy $pharmacy)
    {
        return view('pharmacies.edit', compact('pharmacy'));
    }

    public function update(Request $request, Pharmacy $pharmacy)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('pharmacies', 'code')->ignore($pharmacy->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],

            'is_vat_registered' => ['required', 'boolean'],
            'vat_number' => [
                'nullable',
                'string',
                'max:50',
                'required_if:is_vat_registered,1',
            ],
            'vat_rate' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
                'required_if:is_vat_registered,1',
            ],
            'vat_effective_from' => [
                'nullable',
                'date',
            ],
        ]);

        if (! $validated['is_vat_registered']) {
            $validated['vat_number'] = null;
            $validated['vat_rate'] = 18.00;
            $validated['vat_effective_from'] = null;
        }

        $pharmacy->update($validated);

        return redirect()
            ->route('pharmacies.index')
            ->with('success', 'Pharmacy updated successfully.');
    }

    public function toggleStatus(Pharmacy $pharmacy)
    {
        $pharmacy->update([
            'is_active' => ! $pharmacy->is_active,
        ]);

        return redirect()
            ->route('pharmacies.index')
            ->with(
                'success',
                'Pharmacy status updated successfully.'
            );
    }
}
