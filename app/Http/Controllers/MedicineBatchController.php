<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedicineBatchController extends Controller
{
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy, 403, 'No active pharmacy selected.');

        return (int) $pharmacy->id;
    }

    private function findBatch(string $id, int $pharmacyId): MedicineBatch
    {
        return MedicineBatch::where('pharmacy_id', $pharmacyId)
            ->findOrFail($id);
    }

    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $batches = MedicineBatch::with('medicine')
            ->where('pharmacy_id', $pharmacyId)
            ->orderBy('expires_at', 'asc')
            ->get();

        return view('medicines_batch.index', compact('batches'));
    }

    public function create(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicines = Medicine::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        return view('medicines_batch.create', compact('medicines'));
    }

    public function store(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $validated = $request->validate([
            'medicine_id' => [
                'required',
                Rule::exists('medicines', 'id')
                    ->where('pharmacy_id', $pharmacyId),
            ],
            'manufactured_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date', 'after:manufactured_at'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'numeric', 'min:1'],
            'status' => ['required', 'boolean'],
        ]);

        $batchNumber = DB::transaction(function () use ($validated, $pharmacyId) {

            $medicine = Medicine::where('pharmacy_id', $pharmacyId)
                ->findOrFail($validated['medicine_id']);

            $month = now()->format('Ym');

            $lastBatch = MedicineBatch::where('pharmacy_id', $pharmacyId)
                ->where('batch_number', 'like', "BNO-$month-%")
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = $lastBatch
                ? ((int) substr($lastBatch->batch_number, -3)) + 1
                : 1;

            $batchNumber = 'BNO-' . $month . '-' . str_pad(
                $nextNumber,
                3,
                '0',
                STR_PAD_LEFT
            );

            // Convert pack quantity into base-unit quantity.
            $baseQuantity = $validated['quantity'] * $medicine->units_per_pack;

            // Create medicine batch.
            $medicineBatch = MedicineBatch::create([
                'pharmacy_id' => $pharmacyId,
                'medicine_id' => $medicine->id,
                'batch_number' => $batchNumber,
                'manufactured_at' => $validated['manufactured_at'] ?? null,
                'expires_at' => $validated['expires_at'],
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'quantity' => $baseQuantity,
                'status' => $validated['status'],
            ]);

            // Record stock movement.
            StockMovement::create([
                'pharmacy_id' => $pharmacyId,
                'medicine_id' => $medicine->id,
                'medicine_batch_id' => $medicineBatch->id,
                'type' => 'IN',
                'quantity' => $baseQuantity,
                'reference' => $batchNumber,
                'notes' => 'Medicine received into stock',
                'created_by' => Auth::id(),
            ]);

            return $batchNumber;
        });

        return redirect()
            ->route('medicines_batch.index')
            ->with('success', "Medicine Received Successfully. Batch Number: {$batchNumber}");
    }

    public function show(string $id)
    {
        //
    }

    public function edit(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicineBatch = $this->findBatch($id, $pharmacyId);

        $medicines = Medicine::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        return view('medicines_batch.edit', compact(
            'medicineBatch',
            'medicines'
        ));
    }

    public function update(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicineBatch = $this->findBatch($id, $pharmacyId);

        $validated = $request->validate([
            'medicine_id' => [
                'required',
                Rule::exists('medicines', 'id')
                    ->where('pharmacy_id', $pharmacyId),
            ],
            'manufactured_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date', 'after:manufactured_at'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'boolean'],
        ]);

        $medicineBatch->update([
            'medicine_id' => $validated['medicine_id'],
            'manufactured_at' => $validated['manufactured_at'] ?? null,
            'expires_at' => $validated['expires_at'],
            'purchase_price' => $validated['purchase_price'],
            'selling_price' => $validated['selling_price'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('medicines_batch.index')
            ->with('success', 'Medicine Batch updated successfully');
    }

    public function destroy(Request $request, string $id)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicineBatch = $this->findBatch($id, $pharmacyId);

        $batchNumber = $medicineBatch->batch_number;

        $medicineBatch->delete();

        return redirect()
            ->route('medicines_batch.index')
            ->with('success', "Medicine Batch Deleted Successfully: Batch Number - {$batchNumber}");
    }

    // FEFO implementation
    public function testFefo(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicines = Medicine::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        $batches = collect();

        if ($request->filled('medicine_id')) {

            $validated = $request->validate([
                'medicine_id' => [
                    'required',
                    Rule::exists('medicines', 'id')
                        ->where('pharmacy_id', $pharmacyId),
                ],
            ]);

            $batches = MedicineBatch::availableForFefo()
                ->where('pharmacy_id', $pharmacyId)
                ->where('medicine_id', $validated['medicine_id'])
                ->with('medicine')
                ->get();
        }

        return view(
            'medicines_batch.fefo_test',
            compact('batches', 'medicines')
        );
    }
}
