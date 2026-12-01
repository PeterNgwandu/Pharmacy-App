<?php

namespace App\Http\Controllers;

use App\Models\MedicineBatch;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy, 403, 'No active pharmacy selected.');

        return (int) $pharmacy->id;
    }

    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $stockMovements = StockMovement::with([
                'medicine',
                'medicineBatch',
                'creator'
            ])
            ->where('pharmacy_id', $pharmacyId)
            ->latest()
            ->get();

        return view('stock_movements.index', compact('stockMovements'));
    }

    public function createAdjustment(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $batches = MedicineBatch::with('medicine')
            ->where('pharmacy_id', $pharmacyId)
            ->where('status', true)
            ->orderBy('expires_at', 'asc')
            ->get();

        return view('stock_movements.adjustment', compact('batches'));
    }

    public function adjustmentStore(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $validated = $request->validate([
            'medicine_batch_id' => [
                'required',
                Rule::exists('medicine_batches', 'id')
                    ->where('pharmacy_id', $pharmacyId),
            ],
            'adjustment_type' => [
                'required',
                'in:increase,decrease',
            ],
            'quantity' => [
                'required',
                'numeric',
                'min:1',
            ],
            'notes' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        DB::transaction(function () use ($validated, $pharmacyId) {

            // Lock the pharmacy row to serialize reference generation
            // for adjustments within this pharmacy.
            DB::table('pharmacies')
                ->where('id', $pharmacyId)
                ->lockForUpdate()
                ->first();

            // Retrieve and lock the batch within the active pharmacy.
            $medicineBatch = MedicineBatch::where('pharmacy_id', $pharmacyId)
                ->lockForUpdate()
                ->findOrFail($validated['medicine_batch_id']);

            $quantity = $validated['quantity'];

            if ($validated['adjustment_type'] === 'increase') {

                $movementQuantity = $quantity;
                $newQuantity = $medicineBatch->quantity + $quantity;

            } else {

                if ($quantity > $medicineBatch->quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Adjustment quantity cannot be greater than current stock.',
                    ]);
                }

                $movementQuantity = -$quantity;
                $newQuantity = $medicineBatch->quantity - $quantity;
            }

            // Update batch quantity.
            $medicineBatch->update([
                'quantity' => $newQuantity,
            ]);

            // Generate pharmacy-specific adjustment reference.
            $month = now()->format('Ym');

            $lastMovement = StockMovement::where('pharmacy_id', $pharmacyId)
                ->where('reference', 'like', "ADJ-$month-%")
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = $lastMovement
                ? ((int) substr($lastMovement->reference, -3)) + 1
                : 1;

            $reference = 'ADJ-' . $month . '-' . str_pad(
                $nextNumber,
                3,
                '0',
                STR_PAD_LEFT
            );

            // Record the stock movement.
            StockMovement::create([
                'pharmacy_id' => $pharmacyId,
                'medicine_id' => $medicineBatch->medicine_id,
                'medicine_batch_id' => $medicineBatch->id,
                'type' => 'ADJUSTMENT',
                'quantity' => $movementQuantity,
                'reference' => $reference,
                'notes' => $validated['notes'],
                'created_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('stock_movement.listings')
            ->with('success', 'Stock adjustment completed successfully');
    }
}
