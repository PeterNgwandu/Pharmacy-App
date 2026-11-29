<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DosageForm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DosageFormController extends Controller
{
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy, 403, 'No active pharmacy selected.');

        return (int) $pharmacy->id;
    }

    private function findDosageForm(string $id, int $pharmacyId): DosageForm
    {
        return DosageForm::where('pharmacy_id', $pharmacyId)
            ->findOrFail($id);
    }

    public function index()
    {
        return redirect()->route('categories.index');
    }

    public function create()
    {
        return redirect()->route('categories.index');
    }

    public function store(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('dosage_forms', 'name')
                    ->where('pharmacy_id', $pharmacyId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        DosageForm::create([
            'pharmacy_id' => $pharmacyId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Dosage Form Created Successfully');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $dosageForm = $this->findDosageForm($id, $pharmacyId);

        $categories = Category::where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        $dosage_forms = DosageForm::where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        return view('category.index', compact(
            'dosageForm',
            'categories',
            'dosage_forms'
        ));
    }

    public function update(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $dosageForm = $this->findDosageForm($id, $pharmacyId);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('dosage_forms', 'name')
                    ->where('pharmacy_id', $pharmacyId)
                    ->ignore($dosageForm->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $dosageForm->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Dosage Form Updated Successfully');
    }

    public function destroy(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $dosageForm = $this->findDosageForm($id, $pharmacyId);

        if ($dosageForm->medicines()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Cannot delete dosage form in use.');
        }

        $dosageForm->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Dosage Form Deleted Successfully');
    }
}
