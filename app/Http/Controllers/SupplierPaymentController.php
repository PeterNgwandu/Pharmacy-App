<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\SupplierPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPaymentController extends Controller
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
     * Record a supplier payment against a purchase.
     */
    public function store(Request $request, Purchase $purchase)
    {
        $pharmacyId = $this->activePharmacyId($request);

        // Validate submitted payment details.
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method' => ['required', 'in:CASH,LIPA_HAPA,BANK'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($purchase, $validated, $pharmacyId) {

            // Lock the purchase and ensure it belongs to the active pharmacy.
            $lockedPurchase = Purchase::where('pharmacy_id', $pharmacyId)
                ->whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Calculate total payments recorded for this pharmacy's purchase.
            $totalPaid = $lockedPurchase->payments()
                ->where('pharmacy_id', $pharmacyId)
                ->sum('amount');

            // Calculate outstanding balance.
            $purchaseTotal = (float) $lockedPurchase->total_amount;

            $outstandingBalance = round(
                $purchaseTotal - (float) $totalPaid,
                2
            );

            // Prevent payments when the purchase is fully paid.
            if ($outstandingBalance <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This purchase is already fully paid.',
                ]);
            }

            $paymentAmount = round((float) $validated['amount'], 2);

            // Prevent overpayment.
            if ($paymentAmount > $outstandingBalance) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount cannot exceed the outstanding balance of TZS '
                        . number_format($outstandingBalance, 2) . '.',
                ]);
            }

            // Record the payment under the active pharmacy.
            SupplierPayment::create([
                'pharmacy_id' => $pharmacyId,
                'purchase_id' => $lockedPurchase->id,
                'amount' => $paymentAmount,
                'payment_method' => $validated['payment_method'],
                'payment_reference' => $validated['payment_reference'] ?? null,
                'payment_date' => $validated['payment_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('purchases.show', $purchase->id)
            ->with('success', 'Supplier payment recorded successfully.');
    }
}
