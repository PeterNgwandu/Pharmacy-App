<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemBatch;
use App\Models\StockMovement;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;

class SalesController extends Controller
{
    /**
     * Get active pharmacy ID from middleware.
     */
    private function activePharmacyId(Request $request): int
    {
        $pharmacy = $request->attributes->get('activePharmacy');

        abort_unless($pharmacy, 403, 'No active pharmacy selected.');

        return (int) $pharmacy->id;
    }

    /**
     * Find a sale belonging to the active pharmacy.
     */
    private function findSale(string $id, int $pharmacyId): Sale
    {
        return Sale::where('pharmacy_id', $pharmacyId)
            ->findOrFail($id);
    }

    /**
     * Display sales for the active pharmacy.
     */
    public function index(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $sales = Sale::where('pharmacy_id', $pharmacyId)
            ->with([
                'creator',
                'payment' => function ($query) use ($pharmacyId) {
                    $query->where('pharmacy_id', $pharmacyId);
                },
                'items' => function ($query) use ($pharmacyId) {
                    $query->where('pharmacy_id', $pharmacyId);
                },
            ])

            // Invoice search
            ->when($request->search, function ($query) use ($request) {
                $query->where(
                    'invoice_number',
                    'like',
                    '%' . $request->search . '%'
                );
            })

            // From date
            ->when($request->from_date, function ($query) use ($request) {
                $query->whereDate(
                    'created_at',
                    '>=',
                    $request->from_date
                );
            })

            // To date
            ->when($request->to_date, function ($query) use ($request) {
                $query->whereDate(
                    'created_at',
                    '<=',
                    $request->to_date
                );
            })

            // Payment method
            ->when($request->payment_method, function ($query) use ($request, $pharmacyId) {
                $query->whereHas('payment', function ($paymentQuery) use ($request, $pharmacyId) {
                    $paymentQuery
                        ->where('pharmacy_id', $pharmacyId)
                        ->where('payment_method', $request->payment_method);
                });
            })

            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('sales.index', compact('sales'));
    }

    /**
     * Display POS page.
     */
    public function create(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $medicines = Medicine::where('pharmacy_id', $pharmacyId)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        return view('sales.create', compact('medicines'));
    }

    /**
     * Preview cart prices and FEFO allocations.
     */
    public function preview(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],

            'items.*.medicine_id' => [
                'required',
                'integer',
                Rule::exists('medicines', 'id')
                    ->where('pharmacy_id', $pharmacyId)
                    ->where('status', true),
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $results = [];

        $grandTotal = 0;

        foreach ($validated['items'] as $item) {

            $medicine = Medicine::where('pharmacy_id', $pharmacyId)
                ->where('status', true)
                ->findOrFail($item['medicine_id']);

            $requestedPacks = (int) $item['quantity'];

            if ((int) $medicine->units_per_pack <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Invalid units per pack for {$medicine->name}.",
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | Get available batches using FEFO
            |--------------------------------------------------------------------------
            */

            $batches = MedicineBatch::availableForFefo()
                ->where('pharmacy_id', $pharmacyId)
                ->where('medicine_id', $medicine->id)
                ->get();

            $remainingPacks = $requestedPacks;

            $itemTotal = 0;

            $allocations = [];

            /*
            |--------------------------------------------------------------------------
            | Allocate requested packs from batches
            |--------------------------------------------------------------------------
            */

            foreach ($batches as $batch) {

                if ($remainingPacks <= 0) {
                    break;
                }

                $availablePacks = intdiv(
                    (int) $batch->quantity,
                    (int) $medicine->units_per_pack
                );

                if ($availablePacks <= 0) {
                    continue;
                }

                $allocatedPacks = min(
                    $availablePacks,
                    $remainingPacks
                );

                $subtotal =
                    $allocatedPacks *
                    (float) $batch->selling_price;

                $itemTotal += $subtotal;

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'expires_at' => $batch->expires_at->format('Y-m-d'),
                    'quantity' => $allocatedPacks,
                    'unit_price' => (float) $batch->selling_price,
                    'subtotal' => $subtotal,
                ];

                $remainingPacks -= $allocatedPacks;
            }

            /*
            |--------------------------------------------------------------------------
            | Check stock availability
            |--------------------------------------------------------------------------
            */

            if ($remainingPacks > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock for {$medicine->name}.",
                ], 422);
            }

            $effectiveUnitPrice =
                $itemTotal / $requestedPacks;

            $results[] = [
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'quantity' => $requestedPacks,
                'pack_unit' => $medicine->pack_unit,
                'unit_price' => $effectiveUnitPrice,
                'subtotal' => $itemTotal,
                'allocations' => $allocations,
            ];

            $grandTotal += $itemTotal;
        }

        return response()->json([
            'success' => true,
            'items' => $results,
            'grand_total' => $grandTotal,
        ]);
    }

    /**
     * Calculate FEFO allocation.
     */
    private function calculateFefo(
        int $medicineId,
        int $requestedPacks,
        int $pharmacyId
    ): array {

        $medicine = Medicine::where('pharmacy_id', $pharmacyId)
            ->findOrFail($medicineId);

        $batches = MedicineBatch::availableForFefo()
            ->where('pharmacy_id', $pharmacyId)
            ->where('medicine_id', $medicineId)
            ->lockForUpdate()
            ->get();

        $remainingPacks = $requestedPacks;

        $allocations = [];

        $totalAmount = 0;

        foreach ($batches as $batch) {

            if ($remainingPacks <= 0) {
                break;
            }

            $availablePacks = intdiv(
                (int) $batch->quantity,
                (int) $medicine->units_per_pack
            );

            if ($availablePacks <= 0) {
                continue;
            }

            $allocatedPacks = min(
                $availablePacks,
                $remainingPacks
            );

            $subtotal =
                $allocatedPacks *
                $batch->selling_price;

            $totalAmount += $subtotal;

            $allocations[] = [
                'medicine_batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'expires_at' => $batch->expires_at->format('Y-m-d'),
                'quantity' => $allocatedPacks,
                'unit_price' => (float) $batch->selling_price,
                'subtotal' => $subtotal,
            ];

            $remainingPacks -= $allocatedPacks;
        }

        if ($remainingPacks > 0) {
            throw ValidationException::withMessages([
                'quantity' =>
                    "Insufficient stock for {$medicine->name}. " .
                    "Requested {$requestedPacks} packs, " .
                    "but only " .
                    ($requestedPacks - $remainingPacks) .
                    " packs are available.",
            ]);
        }

        return [
            'medicine_id' => $medicine->id,
            'medicine_name' => $medicine->name,
            'requested_packs' => $requestedPacks,
            'total_amount' => $totalAmount,
            'allocations' => $allocations,
        ];
    }

    /**
     * Process a completed sale.
     */
    public function store(Request $request)
    {
        $pharmacyId = $this->activePharmacyId($request);

        /*
        |--------------------------------------------------------------------------
        | 1. VALIDATE REQUEST
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.medicine_id' => [
                'required',
                'integer',
                Rule::exists('medicines', 'id')
                    ->where('pharmacy_id', $pharmacyId)
                    ->where('status', true),
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'integer',
                'min:1',
            ],

            'payment_method' => [
                'required',
                'in:CASH,LIPA_HAPA,BANK',
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0',
            ],
        ]);

        try {

            /*
            |--------------------------------------------------------------------------
            | 2. START DATABASE TRANSACTION
            |--------------------------------------------------------------------------
            */

            $sale = DB::transaction(function () use ($validated, $pharmacyId) {

                // Lock pharmacy row while processing the sale.
                DB::table('pharmacies')
                    ->where('id', $pharmacyId)
                    ->lockForUpdate()
                    ->first();

                $grandTotal = 0;

                $cartItems = [];

                /*
                |--------------------------------------------------------------------------
                | 3. PREPARE CART ITEMS
                |--------------------------------------------------------------------------
                */

                foreach ($validated['items'] as $item) {

                    $medicine = Medicine::where('pharmacy_id', $pharmacyId)
                        ->with('batches')
                        ->findOrFail($item['medicine_id']);

                    $packQuantity = (int) $item['quantity'];

                    /*
                    |--------------------------------------------------------------------------
                    | Get FEFO batches belonging to active pharmacy
                    |--------------------------------------------------------------------------
                    */

                    $batches = MedicineBatch::where('pharmacy_id', $pharmacyId)
                        ->where('medicine_id', $medicine->id)
                        ->where('status', true)
                        ->where('quantity', '>', 0)
                        ->whereDate('expires_at', '>=', now()->toDateString())
                        ->orderBy('expires_at', 'asc')
                        ->lockForUpdate()
                        ->get();

                    if ($batches->isEmpty()) {
                        throw new \Exception(
                            "No available stock for {$medicine->name}."
                        );
                    }

                    $unitsPerPack = (int) $medicine->units_per_pack;

                    if ($unitsPerPack <= 0) {
                        throw new \Exception(
                            "Invalid units per pack for {$medicine->name}."
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Convert packs to base units
                    |--------------------------------------------------------------------------
                    */

                    $requiredBaseUnits =
                        $packQuantity * $unitsPerPack;

                    $availableBaseUnits = $batches->sum(function ($batch) {
                        return (int) $batch->quantity;
                    });

                    if ($availableBaseUnits < $requiredBaseUnits) {
                        throw new \Exception(
                            "Insufficient stock for {$medicine->name}. " .
                            "Required: {$requiredBaseUnits} {$medicine->base_unit}, " .
                            "Available: {$availableBaseUnits} {$medicine->base_unit}."
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Calculate price using FEFO batches
                    |--------------------------------------------------------------------------
                    */

                    $remainingBaseUnits = $requiredBaseUnits;

                    $itemTotal = 0;

                    $batchAllocations = [];

                    foreach ($batches as $batch) {

                        if ($remainingBaseUnits <= 0) {
                            break;
                        }

                        $batchAvailable = (int) $batch->quantity;

                        $allocatedBaseUnits = min(
                            $remainingBaseUnits,
                            $batchAvailable
                        );

                        $allocatedPacks =
                            $allocatedBaseUnits / $unitsPerPack;

                        $batchSellingPrice =
                            (float) $batch->selling_price;

                        $batchSubtotal =
                            $allocatedPacks * $batchSellingPrice;

                        $itemTotal += $batchSubtotal;

                        $batchAllocations[] = [
                            'batch' => $batch,
                            'allocated_base_units' => $allocatedBaseUnits,
                            'allocated_packs' => $allocatedPacks,
                            'unit_price' => $batchSellingPrice,
                            'subtotal' => $batchSubtotal,
                        ];

                        $remainingBaseUnits -= $allocatedBaseUnits;
                    }

                    if ($remainingBaseUnits > 0) {
                        throw new \Exception(
                            "Unable to allocate complete stock for {$medicine->name}."
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Weighted average unit price
                    |--------------------------------------------------------------------------
                    */

                    $effectiveUnitPrice =
                        $itemTotal / $packQuantity;

                    $grandTotal += $itemTotal;

                    $cartItems[] = [
                        'medicine' => $medicine,
                        'pack_quantity' => $packQuantity,
                        'required_base_units' => $requiredBaseUnits,
                        'selling_price' => $effectiveUnitPrice,
                        'subtotal' => $itemTotal,
                        'batch_allocations' => $batchAllocations,
                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | 4. GENERATE INVOICE NUMBER
                |--------------------------------------------------------------------------
                */

                $invoiceNumber = $this->generateInvoiceNumber($pharmacyId);

                /*
                |--------------------------------------------------------------------------
                | 5. CREATE SALE
                |--------------------------------------------------------------------------
                */

                $sale = Sale::create([
                    'pharmacy_id' => $pharmacyId,
                    'invoice_number' => $invoiceNumber,
                    'total_amount' => $grandTotal,
                    'created_by' => Auth::id(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | 6. PROCESS EACH SALE ITEM
                |--------------------------------------------------------------------------
                */

                foreach ($cartItems as $cartItem) {

                    $medicine = $cartItem['medicine'];

                    $saleItem = SaleItem::create([
                        'pharmacy_id' => $pharmacyId,
                        'sale_id' => $sale->id,
                        'medicine_id' => $medicine->id,
                        'quantity' => $cartItem['pack_quantity'],
                        'unit_price' => $cartItem['selling_price'],
                        'subtotal' => $cartItem['subtotal'],
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | 7. PROCESS FEFO BATCH ALLOCATIONS
                    |--------------------------------------------------------------------------
                    */

                    foreach ($cartItem['batch_allocations'] as $allocation) {

                        $batch = $allocation['batch'];

                        $allocatedBaseUnits =
                            $allocation['allocated_base_units'];

                        /*
                        |--------------------------------------------------------------------------
                        | Deduct stock
                        |--------------------------------------------------------------------------
                        */

                        $batch->quantity =
                            (int) $batch->quantity - $allocatedBaseUnits;

                        $batch->save();

                        /*
                        |--------------------------------------------------------------------------
                        | Create Sale Item Batch
                        |--------------------------------------------------------------------------
                        |
                        | Preserve the original sale_item_id assignment.
                        |
                        */

                        SaleItemBatch::create([
                            'pharmacy_id' => $pharmacyId,
                            'sale_item_id' => $saleItem->id,
                            'medicine_batch_id' => $batch->id,
                            'quantity' => $allocatedBaseUnits,
                            'unit_price' => $allocation['unit_price'],
                        ]);

                        /*
                        |--------------------------------------------------------------------------
                        | Create Stock Movement
                        |--------------------------------------------------------------------------
                        */

                        StockMovement::create([
                            'pharmacy_id' => $pharmacyId,
                            'medicine_id' => $medicine->id,
                            'medicine_batch_id' => $batch->id,
                            'type' => 'OUT',
                            'quantity' => $allocatedBaseUnits,
                            'reference' => $invoiceNumber,
                            'notes' => 'Medicine sold - FEFO allocation',
                            'created_by' => Auth::id(),
                        ]);
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | 8. CREATE PAYMENT
                |--------------------------------------------------------------------------
                */

                $sale->payment()->create([
                    'pharmacy_id' => $pharmacyId,
                    'amount' => $grandTotal,
                    'payment_method' => $validated['payment_method'],
                ]);

                return $sale;
            });

            /*
            |--------------------------------------------------------------------------
            | 9. SUCCESS
            |--------------------------------------------------------------------------
            */

            return redirect()
                ->route('sales.show', $sale->id)
                ->with(
                    'success',
                    "Sale {$sale->invoice_number} completed successfully."
                );

        } catch (\Throwable $e) {

            Log::error('Sale creation failed', [
                'user_id' => Auth::id(),
                'pharmacy_id' => $pharmacyId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Generate unique invoice number per pharmacy.
     */
    private function generateInvoiceNumber(int $pharmacyId): string
    {
        do {

            $invoiceNumber =
                'INV-' .
                now()->format('Ymd') .
                '-' .
                strtoupper(substr(uniqid(), -6));

        } while (
            Sale::where('pharmacy_id', $pharmacyId)
                ->where('invoice_number', $invoiceNumber)
                ->exists()
        );

        return $invoiceNumber;
    }

    /**
     * Display sale.
     */
    public function show(Request $request, Sale $sale)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $sale = $this->findSale((string) $sale->id, $pharmacyId);

        $sale->load([
            'creator',

            'items' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            },

            'items.medicine',

            'items.batches',

            'items.batches.medicineBatch',

            'payment' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            },
        ]);

        return view('sales.show', compact('sale'));
    }

    /**
     * Print sale invoice.
     */
    public function print(Request $request, Sale $sale)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $sale = $this->findSale((string) $sale->id, $pharmacyId);

        $sale->load([
            'creator',
            'items' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            },
            'items.medicine',
            'items.batches',
            'items.batches.medicineBatch',
            'payment' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            },
        ]);

        return view('sales.print', compact('sale'));
    }

    /**
     * Download invoice PDF.
     */
    public function downloadPdf(Request $request, Sale $sale)
    {
        $pharmacyId = $this->activePharmacyId($request);

        $sale = $this->findSale((string) $sale->id, $pharmacyId);

        $sale->load([
            'creator',
            'items' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            },
            'items.medicine',
            'items.batches',
            'items.batches.medicineBatch',
            'payment' => function ($query) use ($pharmacyId) {
                $query->where('pharmacy_id', $pharmacyId);
            },
        ]);

        $pdf = Pdf::loadView('sales.print', compact('sale'));

        $filename = $sale->invoice_number . '.pdf';

        return $pdf->download($filename);
    }
}
