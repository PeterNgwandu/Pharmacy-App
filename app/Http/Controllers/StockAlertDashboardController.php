<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class StockAlertDashboardController extends Controller
{
    /**
     * Get the currently active pharmacy ID.
     */
    private function activePharmacyId(Request $request): int
    {
        $activePharmacy = $request->attributes->get('activePharmacy');

        abort_if(
            !$activePharmacy,
            403,
            'No active pharmacy selected.'
        );

        return (int) $activePharmacy->id;
    }

    /**
     * Display the Stock Alerts Dashboard.
     */
    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $today = Carbon::today();
        $expiryLimit = $today->copy()->addDays(30);

        /*
        |--------------------------------------------------------------------------
        | Low Stock and Out of Stock Medicines
        |--------------------------------------------------------------------------
        |
        | reorder_level is stored in packs.
        | Batch quantity is stored in base units.
        |
        */

        $medicines = Medicine::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('status', true)
            ->with([
                'batches' => function ($query) use ($pharmacyId) {
                    $query->where('pharmacy_id', $pharmacyId)
                        ->where('quantity', '>', 0);
                },
            ])
            ->get();

        $lowStockMedicines = collect();
        $outOfStockMedicines = collect();

        foreach ($medicines as $medicine) {

            $unitsPerPack = max(
                (int) $medicine->units_per_pack,
                1
            );

            /*
             * Calculate usable stock in base units.
             *
             * Usable stock:
             * - Batch must be active.
             * - Quantity must be positive.
             * - Batch must not be expired.
             */

            $usableStockBaseUnits = $medicine->batches
                ->filter(function ($batch) use ($today) {
                    return $batch->status
                        && $batch->expires_at !== null
                        && $batch->expires_at->gte($today);
                })
                ->sum('quantity');

            /*
             * Convert base units into packs.
             */
            $usableStockPacks = $usableStockBaseUnits / $unitsPerPack;

            /*
             * Add calculated values to the Medicine model
             * for use in the Blade view.
             */

            $medicine->usable_stock_base_units =
                $usableStockBaseUnits;

            $medicine->usable_stock_packs =
                $usableStockPacks;

            /*
             * Out of Stock
             */
            if ($usableStockBaseUnits <= 0) {

                $outOfStockMedicines->push($medicine);

                continue;
            }

            /*
             * Low Stock
             *
             * reorder_level is in packs.
             */
            if (
                (int) $medicine->reorder_level > 0
                && $usableStockPacks <= (int) $medicine->reorder_level
            ) {
                $lowStockMedicines->push($medicine);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Expiring Soon Batches
        |--------------------------------------------------------------------------
        |
        | Expiring soon means:
        | Today through the next 30 days, inclusive.
        |
        */

        $expiringSoonBatches = MedicineBatch::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('status', true)
            ->where('quantity', '>', 0)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', $today)
            ->whereDate('expires_at', '<=', $expiryLimit)
            ->whereHas('medicine', function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId)
                    ->where('status', true);
            })
            ->with('medicine')
            ->orderBy('expires_at')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Expired Batches
        |--------------------------------------------------------------------------
        */

        $expiredBatches = MedicineBatch::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('status', true)
            ->where('quantity', '>', 0)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', $today)
            ->whereHas('medicine', function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId)
                    ->where('status', true);
            })
            ->with('medicine')
            ->orderBy('expires_at')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Dashboard Summary
        |--------------------------------------------------------------------------
        */

        $summary = [
            'low_stock_count' => $lowStockMedicines->count(),

            'out_of_stock_count' => $outOfStockMedicines->count(),

            'expiring_soon_count' => $expiringSoonBatches
                ->unique('medicine_id')
                ->count(),

            'expired_count' => $expiredBatches
                ->unique('medicine_id')
                ->count(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Return Dashboard View
        |--------------------------------------------------------------------------
        */

        return view('dashboard', compact(
            'summary',
            'lowStockMedicines',
            'outOfStockMedicines',
            'expiringSoonBatches',
            'expiredBatches'
        ));
    }
}
