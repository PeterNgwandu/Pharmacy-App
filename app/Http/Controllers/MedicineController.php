<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DosageForm;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicineController extends Controller
{
    /**
     * Get the active pharmacy ID from middleware.
     */
    private function activePharmacyId(Request $request): int
    {
        $activePharmacy = $request->attributes->get('activePharmacy');

        if (!$activePharmacy) {
            abort(403, 'No active pharmacy selected.');
        }

        return (int) $activePharmacy->id;
    }

    /**
     * Retrieve a medicine belonging to the active pharmacy only.
     */
    private function findMedicineForPharmacy(
        string $id,
        int $pharmacyId
    ): Medicine {
        return Medicine::where('pharmacy_id', $pharmacyId)
            ->findOrFail($id);
    }

    /**
     * Display medicines belonging to the active pharmacy.
     */
    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicines = Medicine::with([
                'category',
                'dosageForm',
                'creator'
            ])
            ->where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        return view('medicines.index', compact('medicines'));
    }

    /**
     * Show the form for creating a medicine.
     */
    public function create(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $categories = Category::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        $dosage_forms = DosageForm::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        return view('medicines.create', compact(
            'categories',
            'dosage_forms'
        ));
    }

    /**
     * Store a new medicine under the active pharmacy.
     */
    public function store(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $validated = $request->validate([

            'name' => ['required', 'string', 'max:255'],

            'generic_name' => ['required', 'string', 'max:255'],

            'brand_name' => ['required', 'string', 'max:255'],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where(fn ($query) => $query->where('pharmacy_id', $pharmacyId)),
            ],

            'dosage_form_id' => [
                'required',
                'integer',
                Rule::exists('dosage_forms', 'id')
                    ->where(fn ($query) => $query->where('pharmacy_id', $pharmacyId)),
            ],

            'strength' => ['required', 'string', 'max:255'],

            'barcode' => ['nullable', 'string', 'max:255'],

            'base_unit' => ['required', 'string', 'max:255'],

            'pack_unit' => ['required', 'string', 'max:255'],

            'units_per_pack' => ['required', 'integer', 'min:1'],

            'reorder_level' => ['required', 'integer', 'min:0'],

        ]);

        Medicine::create([

            'pharmacy_id' => $pharmacyId,

            'name' => $validated['name'],

            'generic_name' => $validated['generic_name'],

            'brand_name' => $validated['brand_name'],

            'category_id' => $validated['category_id'],

            'dosage_form_id' => $validated['dosage_form_id'],

            'strength' => $validated['strength'],

            'barcode' => $validated['barcode'] ?? null,

            'base_unit' => $validated['base_unit'],

            'pack_unit' => $validated['pack_unit'],

            'units_per_pack' => $validated['units_per_pack'],

            'reorder_level' => $validated['reorder_level'],

            'status' => 1,

            'created_by' => $request->user()->id,

        ]);

        return redirect()
            ->route('medicines.index')
            ->with('success', 'Medicine created successfully');
    }

    /**
     * Display the specified medicine.
     *
     * The show page is not currently implemented.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing a medicine.
     */
    public function edit(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicine = $this->findMedicineForPharmacy(
            $id,
            $pharmacyId
        );

        $categories = Category::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        $dosage_forms = DosageForm::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        return view('medicines.edit', compact(
            'medicine',
            'categories',
            'dosage_forms'
        ));
    }

    /**
     * Update a medicine belonging to the active pharmacy.
     */
    public function update(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicine = $this->findMedicineForPharmacy(
            $id,
            $pharmacyId
        );

        $validated = $request->validate([

            'name' => ['required', 'string', 'max:255'],

            'generic_name' => ['required', 'string', 'max:255'],

            'brand_name' => ['required', 'string', 'max:255'],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where(fn ($query) => $query->where('pharmacy_id', $pharmacyId)),
            ],

            'dosage_form_id' => [
                'required',
                'integer',
                Rule::exists('dosage_forms', 'id')
                    ->where(fn ($query) => $query->where('pharmacy_id', $pharmacyId)),
            ],

            'strength' => ['required', 'string', 'max:255'],

            'barcode' => ['nullable', 'string', 'max:255'],

            'base_unit' => ['required', 'string', 'max:255'],

            'pack_unit' => ['required', 'string', 'max:255'],

            'units_per_pack' => ['required', 'integer', 'min:1'],

            'reorder_level' => ['required', 'integer', 'min:0'],

            'status' => ['required', 'boolean'],

        ]);

        $medicine->update([

            'name' => $validated['name'],

            'generic_name' => $validated['generic_name'],

            'brand_name' => $validated['brand_name'],

            'category_id' => $validated['category_id'],

            'dosage_form_id' => $validated['dosage_form_id'],

            'strength' => $validated['strength'],

            'barcode' => $validated['barcode'] ?? null,

            'base_unit' => $validated['base_unit'],

            'pack_unit' => $validated['pack_unit'],

            'units_per_pack' => $validated['units_per_pack'],

            'reorder_level' => $validated['reorder_level'],

            'status' => $validated['status'],

        ]);

        return redirect()
            ->route('medicines.index')
            ->with('success', 'Medicine updated successfully');
    }

    /**
     * Delete a medicine belonging to the active pharmacy.
     */
    public function destroy(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicine = $this->findMedicineForPharmacy(
            $id,
            $pharmacyId
        );

        $medicine->delete();

        return redirect()
            ->route('medicines.index')
            ->with('success', 'Medicine deleted successfully');
    }
}
