<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use Illuminate\Http\Request;

class StockLevelController extends Controller
{
    /**
     * Get the active pharmacy ID from middleware.
     */
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy, 403, 'No active pharmacy selected.');

        return (int) $pharmacy->id;
    }

    /**
     * Display consolidated stock levels for the active pharmacy.
     */
    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $today = today();
        $expiryLimit = today()->addDays(30);

        $query = Medicine::with([
                'category',
                'batches' => function ($batchQuery) use ($pharmacyId) {
                    $batchQuery
                        ->where('pharmacy_id', $pharmacyId)
                        ->where('quantity', '>', 0);
                },
            ])
            ->where('pharmacy_id', $pharmacyId)
            ->orderBy('name');

        /*
         * Search by medicine name, generic name, or barcode.
         */
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($medicineQuery) use ($search) {
                $medicineQuery
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('generic_name', 'ilike', "%{$search}%")
                    ->orWhere('barcode', 'ilike', "%{$search}%");
            });
        }

        /*
         * Filter by category.
         */
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $medicines = $query->get()->map(function ($medicine) use (
            $today,
            $expiryLimit
        ) {
            $unitsPerPack = max((int) $medicine->units_per_pack, 1);

            $totalStockBaseUnits = $medicine->batches
                ->sum('quantity');

            $usableStockBaseUnits = $medicine->batches
                ->filter(function ($batch) use ($today) {
                    return $batch->status
                        && $batch->expires_at
                        && $batch->expires_at->gte($today);
                })
                ->sum('quantity');

            $expiredStockBaseUnits = $medicine->batches
                ->filter(function ($batch) use ($today) {
                    return $batch->status
                        && $batch->expires_at
                        && $batch->expires_at->lt($today);
                })
                ->sum('quantity');

            $expiringSoonBaseUnits = $medicine->batches
                ->filter(function ($batch) use ($today, $expiryLimit) {
                    return $batch->status
                        && $batch->expires_at
                        && $batch->expires_at->gte($today)
                        && $batch->expires_at->lte($expiryLimit);
                })
                ->sum('quantity');

            $usableStockPacks = $usableStockBaseUnits / $unitsPerPack;

            /*
             * Reorder level is stored in packs.
             */
            $reorderLevel = (int) $medicine->reorder_level;

            if ($usableStockBaseUnits <= 0) {
                $stockStatus = 'Out of Stock';
            } elseif (
                $reorderLevel > 0
                && $usableStockPacks <= $reorderLevel
            ) {
                $stockStatus = 'Low Stock';
            } else {
                $stockStatus = 'In Stock';
            }

            /*
             * Add calculated inventory values to the medicine model.
             */
            $medicine->total_stock_base_units = $totalStockBaseUnits;

            $medicine->total_stock_packs =
                $totalStockBaseUnits / $unitsPerPack;

            $medicine->usable_stock_base_units =
                $usableStockBaseUnits;

            $medicine->usable_stock_packs =
                $usableStockPacks;

            $medicine->expired_stock_base_units =
                $expiredStockBaseUnits;

            $medicine->expired_stock_packs =
                $expiredStockBaseUnits / $unitsPerPack;

            $medicine->expiring_soon_base_units =
                $expiringSoonBaseUnits;

            $medicine->expiring_soon_packs =
                $expiringSoonBaseUnits / $unitsPerPack;

            $medicine->stock_status = $stockStatus;

            return $medicine;
        });

        /*
         * Filter by stock status.
         */
        if ($request->filled('stock_status')) {
            $medicines = $medicines->filter(function ($medicine) use ($request) {
                return $medicine->stock_status === $request->stock_status;
            });
        }

        /*
         * Summary cards.
         */
        $summary = [
            'total_medicines' => $medicines->count(),

            'in_stock' => $medicines
                ->where('stock_status', 'In Stock')
                ->count(),

            'low_stock' => $medicines
                ->where('stock_status', 'Low Stock')
                ->count(),

            'out_of_stock' => $medicines
                ->where('stock_status', 'Out of Stock')
                ->count(),

            'expiring_soon' => $medicines
                ->filter(fn ($medicine) =>
                    $medicine->expiring_soon_base_units > 0
                )
                ->count(),

            'expired' => $medicines
                ->filter(fn ($medicine) =>
                    $medicine->expired_stock_base_units > 0
                )
                ->count(),
        ];

        $categories = \App\Models\Category::where('pharmacy_id', $pharmacyId)
            ->orderBy('name')
            ->get();

        return view('stock_levels.index', compact(
            'medicines',
            'summary',
            'categories'
        ));
    }
}
