<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierAccountController extends Controller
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
     * Display supplier account summaries.
     */
    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $search = $request->input('search');
        $paymentStatus = $request->input('payment_status');
        $supplierId = $request->input('supplier_id');

        // Supplier dropdown: active pharmacy only.
        $supplierOptions = Supplier::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get([
                'id',
                'name',
            ]);

        // Supplier account summaries: active pharmacy only.
        $suppliers = Supplier::query()
            ->where('suppliers.pharmacy_id', $pharmacyId)
            ->select([
                'suppliers.id',
                'suppliers.name',
                'suppliers.phone',
                'suppliers.email',
                'suppliers.status',
            ])
            ->selectSub(
                DB::table('purchases')
                    ->selectRaw('COALESCE(SUM(purchases.total_amount), 0)')
                    ->where('purchases.pharmacy_id', $pharmacyId)
                    ->whereColumn('purchases.supplier_id', 'suppliers.id'),
                'total_purchases'
            )
            ->selectSub(
                DB::table('purchases')
                    ->join(
                        'supplier_payments',
                        'supplier_payments.purchase_id',
                        '=',
                        'purchases.id'
                    )
                    ->selectRaw('COALESCE(SUM(supplier_payments.amount), 0)')
                    ->where('purchases.pharmacy_id', $pharmacyId)
                    ->where('supplier_payments.pharmacy_id', $pharmacyId)
                    ->whereColumn('purchases.supplier_id', 'suppliers.id'),
                'total_paid'
            )
            ->when($search, function ($query, $search) {
                $query->where('suppliers.name', 'ilike', "%{$search}%");
            })
            ->when($supplierId, function ($query, $supplierId) {
                $query->where('suppliers.id', $supplierId);
            })
            ->when($paymentStatus, function ($query, $paymentStatus) use ($pharmacyId) {

                if ($paymentStatus === 'unpaid') {
                    $query->whereRaw(
                        '(SELECT COALESCE(SUM(p.total_amount), 0)
                          FROM purchases p
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?) > 0',
                        [$pharmacyId]
                    )->whereRaw(
                        '(SELECT COALESCE(SUM(sp.amount), 0)
                          FROM supplier_payments sp
                          JOIN purchases p ON p.id = sp.purchase_id
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?
                          AND sp.pharmacy_id = ?) = 0',
                        [$pharmacyId, $pharmacyId]
                    );
                } elseif ($paymentStatus === 'partial') {
                    $query->whereRaw(
                        '(SELECT COALESCE(SUM(sp.amount), 0)
                          FROM supplier_payments sp
                          JOIN purchases p ON p.id = sp.purchase_id
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?
                          AND sp.pharmacy_id = ?) > 0',
                        [$pharmacyId, $pharmacyId]
                    )->whereRaw(
                        '(SELECT COALESCE(SUM(sp.amount), 0)
                          FROM supplier_payments sp
                          JOIN purchases p ON p.id = sp.purchase_id
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?
                          AND sp.pharmacy_id = ?)
                         <
                         (SELECT COALESCE(SUM(p.total_amount), 0)
                          FROM purchases p
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?)',
                        [$pharmacyId, $pharmacyId, $pharmacyId]
                    );
                } elseif ($paymentStatus === 'paid') {
                    $query->whereRaw(
                        '(SELECT COALESCE(SUM(sp.amount), 0)
                          FROM supplier_payments sp
                          JOIN purchases p ON p.id = sp.purchase_id
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?
                          AND sp.pharmacy_id = ?)
                         >=
                         (SELECT COALESCE(SUM(p.total_amount), 0)
                          FROM purchases p
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?)
                         AND
                         (SELECT COALESCE(SUM(p.total_amount), 0)
                          FROM purchases p
                          WHERE p.supplier_id = suppliers.id
                          AND p.pharmacy_id = ?) > 0',
                        [$pharmacyId, $pharmacyId, $pharmacyId, $pharmacyId]
                    );
                }
            })
            ->orderBy('suppliers.name')
            ->paginate(15)
            ->withQueryString();

        // Overall summary for the active pharmacy only.
        $summary = DB::table('purchases')
            ->where('pharmacy_id', $pharmacyId)
            ->selectRaw('COALESCE(SUM(total_amount), 0) AS total_purchases')
            ->first();

        $totalPaid = DB::table('supplier_payments')
            ->where('pharmacy_id', $pharmacyId)
            ->sum('amount');

        $totalPurchases = (float) $summary->total_purchases;

        $summary = [
            'total_purchases' => $totalPurchases,
            'total_paid' => (float) $totalPaid,
            'outstanding_balance' => max(
                0,
                round($totalPurchases - (float) $totalPaid, 2)
            ),
        ];

        return view('supplier_accounts.index', compact(
            'suppliers',
            'supplierId',
            'supplierOptions',
            'search',
            'paymentStatus',
            'summary'
        ));
    }

    /**
     * Display a supplier account.
     */
    public function show(Request $request, Supplier $supplier)
    {
        $pharmacyId = $this->activePharmacyId($request);

        // Prevent viewing a supplier account from another pharmacy.
        $supplier = Supplier::where('pharmacy_id', $pharmacyId)
            ->whereKey($supplier->id)
            ->firstOrFail();

        $supplier->load([
            'purchases' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId)
                    ->with([
                        'payments' => function ($paymentQuery) use ($pharmacyId) {
                            $paymentQuery->where('pharmacy_id', $pharmacyId)
                                ->with('creator');
                        },
                        'creator',
                    ])
                    ->orderByDesc('purchase_date')
                    ->orderByDesc('id');
            },
        ]);

        $totalPurchases = 0;
        $totalPaid = 0;

        foreach ($supplier->purchases as $purchase) {
            $purchaseTotal = (float) $purchase->total_amount;
            $purchasePaid = (float) $purchase->payments->sum('amount');

            $purchaseOutstanding = max(
                0,
                round($purchaseTotal - $purchasePaid, 2)
            );

            $purchase->total_paid = round($purchasePaid, 2);
            $purchase->outstanding_balance = $purchaseOutstanding;

            if ($purchasePaid <= 0) {
                $purchase->payment_status = 'Unpaid';
            } elseif ($purchaseOutstanding > 0) {
                $purchase->payment_status = 'Partially Paid';
            } else {
                $purchase->payment_status = 'Paid';
            }

            $totalPurchases += $purchaseTotal;
            $totalPaid += $purchasePaid;
        }

        $totalPurchases = round($totalPurchases, 2);
        $totalPaid = round($totalPaid, 2);

        $outstandingBalance = max(
            0,
            round($totalPurchases - $totalPaid, 2)
        );

        return view('supplier_accounts.show', compact(
            'supplier',
            'totalPurchases',
            'totalPaid',
            'outstandingBalance'
        ));
    }
}
