<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DosageForm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy, 403, 'No active pharmacy selected.');

        return (int) $pharmacy->id;
    }

    private function findCategory(string $id, int $pharmacyId): Category
    {
        return Category::where('pharmacy_id', $pharmacyId)
            ->findOrFail($id);
    }

    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $categories = Category::where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        $dosage_forms = DosageForm::where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        return view('category.index', compact('categories', 'dosage_forms'));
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
                Rule::unique('categories', 'name')
                    ->where('pharmacy_id', $pharmacyId),
            ],
        ]);

        Category::create([
            'pharmacy_id' => $pharmacyId,
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category Created Successfully');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $category = $this->findCategory($id, $pharmacyId);

        $categories = Category::where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        $dosage_forms = DosageForm::where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        return view('category.index', compact(
            'category',
            'categories',
            'dosage_forms'
        ));
    }

    public function update(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $category = $this->findCategory($id, $pharmacyId);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')
                    ->where('pharmacy_id', $pharmacyId)
                    ->ignore($category->id),
            ],
        ]);

        $category->update([
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category Updated Successfully');
    }

    public function destroy(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $category = $this->findCategory($id, $pharmacyId);

        if ($category->medicines()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', 'Cannot delete category in use.');
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category Deleted Successfully');
    }
}
