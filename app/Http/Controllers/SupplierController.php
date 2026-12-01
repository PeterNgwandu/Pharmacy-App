<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplierController extends Controller
{
    /**
     * Get the active pharmacy ID.
     */
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_if(!$pharmacy, 403, 'No active pharmacy selected.');

        return $pharmacy->id;
    }

    /**
     * Find a supplier belonging to the active pharmacy.
     */
    private function findSupplier(Request $request, Supplier $supplier): Supplier
    {
        return Supplier::where('pharmacy_id', $this->activePharmacyId($request))
            ->whereKey($supplier->id)
            ->firstOrFail();
    }

    /**
     * Display suppliers for the active pharmacy.
     */
    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $suppliers = Supplier::with('creator')
            ->where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        return view('suppliers.index', compact('suppliers'));
    }

    /**
     * Show the create form.
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Store a supplier under the active pharmacy.
     */
    public function store(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
        ]);

        Supplier::create([
            'pharmacy_id' => $pharmacyId,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => true,
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the edit form.
     */
    public function edit(Request $request, Supplier $supplier)
    {
        $supplier = $this->findSupplier($request, $supplier);

        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update a supplier belonging to the active pharmacy.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $supplier = $this->findSupplier($request, $supplier);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'boolean'],
        ]);

        $supplier->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier details updated successfully.');
    }

    /**
     * Delete a supplier belonging to the active pharmacy.
     */
    public function destroy(Request $request, Supplier $supplier)
    {
        $supplier = $this->findSupplier($request, $supplier);

        // Prevent deletion if the supplier has purchase records.
        if ($supplier->purchases()->exists()) {
            return redirect()
                ->route('suppliers.index')
                ->with('error', 'This supplier cannot be deleted because it has purchase records.');
        }

        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }
}
