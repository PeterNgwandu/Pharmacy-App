<?php

namespace App\Http\Controllers;

use App\Models\CashClosing;
use App\Models\PaymentReconciliation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountingContoller extends Controller
{
    // Display payment reconcilliation summary

    public function reconciliation(Request $request)
    {
        // Validate the selected date range
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date']
        ]);

        $fromDate = $validated['from_date'] ?? now()->toDateString();
        $toDate = $validated['to_date'] ?? $fromDate;

        if($toDate < $fromDate){
            throw ValidationException::withMessages([
                'to_date' => 'The end date must be on or after the start date.',
            ]);
        }

        // SALES PAYMENTS
        // sales.created_at represents the actual customer payment date.

        $salesPayments = DB::table('payments')
                        ->join('sales', 'payments.sale_id', '=', 'sales.id')
                        ->whereDate('sales.created_at', '>=', $fromDate)
                        ->whereDate('sales.created_at', '<=', $toDate)
                        ->select(
                            'payments.payment_method',
                            DB::raw('SUM(payments.amount) as total_amount')
                        )
                        ->groupBy('payments.payment_method')
                        ->pluck('total_amount', 'payment_method');


        // SUPPLIER PAYMENTS    
        // Supplier payments use supplier_payments.payment_date.

        $suuplierPayments = DB::table('supplier_payments')
                            ->whereDate('payment_date', '>=', $fromDate)
                            ->whereDate('payment_date', '<=', $toDate)
                            ->select(
                                'payment_method',
                                DB::raw('SUM(amount) as total_amount')
                            )
                            ->groupBy('payment_method')
                            ->pluck('total_amount', 'payment_method');


        // PAYMENT RECONCILIATION SUMMARY

        $paymentMethods = [
            'CASH',
            'BANK',
            'LIPA_HAPA'
        ];

        $reconciliation = [];

        foreach($paymentMethods as $method){

            $salesAmount = (float) ($salesPayments[$method] ?? 0);

            $supplierAmount = (float) ($suuplierPayments[$method] ?? 0);

            $reconciliation[$method] = [
                'sales' => $salesAmount,
                'supplier_payments' => $supplierAmount,
                'net_movement' => $salesAmount - $supplierAmount
            ];

        }

        // TOTALS

        $totalSales = collect($reconciliation)->sum('sales');
        $totalSupplierPayments = collect($reconciliation)->sum('supplier_payments');

        $totalNetMovement = collect($reconciliation)->sum('net_movement');


        // CASH CLOSING HISTORY

        $cashClosings = CashClosing::with([
            'creator',
            'reviewer'
        ])
        ->whereBetween('closing_date', [$fromDate, $toDate])
        ->orderByDesc('closing_date')
        ->get();

        // PAYMENT RECONCILIATION HISTORY

        $reconciliationHistory = PaymentReconciliation::with([
            'creator',
            'reviewer',
        ])
        ->whereBetween('reconciliation_date', [$fromDate, $toDate])
        ->orderByDesc('reconciliation_date')
        ->get();

        return view('accounting.reconciliation', compact(
            'fromDate',
            'toDate',
            'reconciliation',
            'totalSales',
            'totalSupplierPayments',
            'totalNetMovement',
            'cashClosings',
            'reconciliationHistory'
        ));


    }

    // Calculate cash transactions for the selected business date

    private function getDailyCashSummary($date)
    {
        // Cash Sales
        $cashSales = DB::table('payments')
                     ->join('sales', 'payments.sale_id', 'sales.id')
                     ->where('payments.payment_method', 'CASH')
                     ->whereDate('sales.created_at', $date)
                     ->sum('payments.amount');

        // Cash Supplier Payments
        $cashPayments = DB::table('supplier_payments')
                        ->where('supplier_payments.payment_method', 'CASH')
                        ->whereDate('supplier_payments.payment_date', $date)
                        ->sum('supplier_payments.amount');

        return [
            'cash_sales' => (float) $cashSales,
            'cash_payments' => (float) $cashPayments,
        ];
    }

    // Display cash closing form

    public function createCashClosing(Request $request)
    {
        $validatad = $request->validate([
            'closing_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $closingDate = $validatad['closing_date'] ?? now()->toDateString();

        // Check whether a closing already exists

        $existingClosing = CashClosing::whereDate(
            'closing_date',
            $closingDate
        )->first();

        // Retrive Daily Transactions

        $summary = $this->getDailyCashSummary($closingDate);

        return view('accounting.cash_closing', compact('closingDate', 'existingClosing', 'summary'));

    }

    // Save and submit daily cash closing

    public function storeCashClosing(Request $request)
    {
        $validated = $request->validate([
            'closing_date' => ['required', 'date', 'before_or_equal:today'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'variance_explanation' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($validated) {

            // Prevent duplicate closing for the same date

            $existingClosing = CashClosing::whereDate('closing_date', $validated['closing_date'])->lockForUpdate()->first();

            if($existingClosing) {
                throw ValidationException::withMessages([
                    'closing_date' => 'Cash closing already exists for this date.',
                ]);
            }

            // Retrive actual transactions from the database

            $summary = $this->getDailyCashSummary($validated['closing_date']);

            $opening_cash = (float) $validated['opening_cash'];
            $cashSales = $summary['cash_sales'];
            $cashPayments = $summary['cash_payments'];

            // Other cash movements are not intergrated

            $otherCashIn = 0;
            $otherCashOut = 0;

            // Calculate Expected cash
            $expectedCash = $opening_cash + $cashSales + $otherCashIn - $cashPayments - $otherCashOut;

            // Actual physical cash counted
            $actualCash = (float) $validated['actual_cash'];

            // Calculate variance

            $variance = $actualCash - $expectedCash;

            // Require an explanation when there is a shortage or surplus.

            if(round($variance, 2) != 0){

                if (empty(trim($validated['variance_explanation'] ?? ''))) {

                    throw ValidationException::withMessages([
                        'variance_explanation' =>
                            'Please explain the cash shortage or surplus before submitting.',
                    ]);
                }

            }

            // Create Cash Closing

            CashClosing::create([
                'closing_date' => $validated['closing_date'],
                'opening_cash' => $opening_cash,
                'cash_sales' => $cashSales,
                'cash_payments' => $cashPayments,
                'other_cash_in' => $otherCashIn,
                'other_cash_out' => $otherCashOut,
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'variance' => $variance,
                'variance_explanation' => $validated['variance_explanation'] ?? null,
                'status' => 'submitted',
                'created_by' => Auth::user()->id,
                'submitted_at' => now()

            ]);

            return redirect()
                    ->route('accounting.reconciliation')
                    ->with('success', 'Daily cash closing submitted successfully for manager approval.');

        });
    }

    public function cashClosingReviews()
    {
        $pendingClosings = CashClosing::with('creator')
                           ->where('status', 'submitted')
                           ->orderBy('closing_date', 'desc')
                           ->get();

        $reviewedClosings = CashClosing::with(['creator', 'reviewer'])
                            ->whereIn('status', ['approved', 'rejected'])
                            ->orderBy('reviewed_at')
                            ->take(20)
                            ->get();

        return view('accounting.cash_closing_reviews', compact('pendingClosings', 'reviewedClosings'));
    }

    public function approveCashClosing(Request $request, CashClosing $cashClosing)
    {
        $validated = $request->validate([
            'manager_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($cashClosing, $validated) {

            $closing = CashClosing::where('id', $cashClosing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($closing->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'closing' => 'This cash closing has already been reviewed or is not awaiting approval.',
                ]);
            }

            $closing->update([
                'status' => 'approved',
                'manager_notes' => $validated['manager_notes'] ?? null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('accounting.cash_closing.reviews')
            ->with('success', 'Cash closing approved successfully.');
    }


    public function rejectCashClosing(Request $request, CashClosing $cashClosing)
    {
        $validated = $request->validate([
            'manager_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($cashClosing, $validated) {

            $closing = CashClosing::where('id', $cashClosing->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($closing->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'closing' => 'This cash closing has already been reviewed or is not awaiting approval.',
                ]);
            }

            $closing->update([
                'status' => 'rejected',
                'manager_notes' => $validated['manager_notes'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('accounting.cash_closing.reviews')
            ->with('success', 'Cash closing rejected successfully.');
    }

    // Reconciliations : BANK AND LIPA HAPA

    private function getReconciliationSystemAmount(
        string $date,
        string $paymentMethod,
        string $transactionType
        ): float 
    {

        if ($transactionType === 'SALES') {

            $amount = DB::table('payments')
                ->join('sales', 'payments.sale_id', '=', 'sales.id')
                ->where('payments.payment_method', $paymentMethod)
                ->whereDate('sales.created_at', $date)
                ->sum('payments.amount');

        } elseif ($transactionType === 'SUPPLIER_PAYMENTS') {

            $amount = DB::table('supplier_payments')
                ->where('payment_method', $paymentMethod)
                ->whereDate('payment_date', $date)
                ->sum('amount');

        } else {

            throw ValidationException::withMessages([
                'transaction_type' => 'Invalid transaction type.',
            ]);

        }

        return (float) $amount;
    }


    public function createPaymentReconciliation(Request $request)
    {
        $validated = $request->validate([
            'reconciliation_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'payment_method' => [
                'nullable',
                'in:BANK,LIPA_HAPA',
            ],

            'transaction_type' => [
                'nullable',
                'in:SALES,SUPPLIER_PAYMENTS',
            ],
        ]);

        $date = $validated['reconciliation_date'] ?? now()->toDateString();

        $paymentMethod = $validated['payment_method'] ?? 'BANK';

        $transactionType = $validated['transaction_type'] ?? 'SALES';

        $systemAmount = $this->getReconciliationSystemAmount(
            $date,
            $paymentMethod,
            $transactionType
        );

        $existingReconciliation = PaymentReconciliation::where(
            'reconciliation_date',
            $date
        )
            ->where('payment_method', $paymentMethod)
            ->where('transaction_type', $transactionType)
            ->first();

        return view('accounting.payment_reconciliation_create', compact(
            'date',
            'paymentMethod',
            'transactionType',
            'systemAmount',
            'existingReconciliation'
        ));
    }

    public function storePaymentReconciliation(Request $request)
    {
        $validated = $request->validate([

            'reconciliation_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'payment_method' => [
                'required',
                'in:BANK,LIPA_HAPA',
            ],

            'transaction_type' => [
                'required',
                'in:SALES,SUPPLIER_PAYMENTS',
            ],

            'verified_amount' => [
                'required',
                'numeric',
                'min:0',
            ],

            'external_reference' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],

        ]);

        DB::transaction(function () use ($validated) {

            $existing = PaymentReconciliation::where(
                'reconciliation_date',
                $validated['reconciliation_date']
            )
                ->where('payment_method', $validated['payment_method'])
                ->where('transaction_type', $validated['transaction_type'])
                ->lockForUpdate()
                ->first();

            if ($existing) {

                throw ValidationException::withMessages([
                    'reconciliation_date' =>
                        'A reconciliation record already exists for this date, payment method and transaction type.',
                ]);

            }

            // Always calculate the system amount on the server.
            // Never trust a system amount submitted by the browser.

            $systemAmount = $this->getReconciliationSystemAmount(
                $validated['reconciliation_date'],
                $validated['payment_method'],
                $validated['transaction_type']
            );

            $verifiedAmount = (float) $validated['verified_amount'];

            $variance = round($verifiedAmount - $systemAmount, 2);

            // An explanation is mandatory when amounts differ.

            if ($variance != 0 && empty(trim($validated['notes'] ?? ''))) {

                throw ValidationException::withMessages([
                    'notes' => 'Please explain the difference between the system amount and verified amount.',
                ]);

            }

            PaymentReconciliation::create([

                'reconciliation_date' => $validated['reconciliation_date'],

                'payment_method' => $validated['payment_method'],

                'transaction_type' => $validated['transaction_type'],

                'system_amount' => $systemAmount,

                'verified_amount' => $verifiedAmount,

                'variance' => $variance,

                'external_reference' => $validated['external_reference'] ?? null,

                'notes' => $validated['notes'] ?? null,

                'status' => 'submitted',

                'created_by' => Auth::id(),

                'submitted_at' => now(),

            ]);

        });

        return redirect()
            ->route('accounting.reconciliation')
            ->with('success', 'Payment reconciliation submitted successfully for manager review.');

    }

    // Payments Recon : Bank and Lipa Manager Approval/Rejects

    public function paymentReconciliationReviews()
    {
        $pendingReconciliations = PaymentReconciliation::with('creator')
            ->where('status', 'submitted')
            ->orderBy('reconciliation_date', 'desc')
            ->get();

        $reviewedReconciliations = PaymentReconciliation::with([
            'creator',
            'reviewer'
        ])
            ->whereIn('status', ['approved', 'rejected'])
            ->orderBy('reviewed_at', 'desc')
            ->take(30)
            ->get();

        return view('accounting.payment_reconciliation_reviews', compact(
            'pendingReconciliations',
            'reviewedReconciliations'
        ));
    }


    public function approvePaymentReconciliation(Request $request, PaymentReconciliation $paymentReconciliation)
    {
        $validated = $request->validate([
            'manager_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($paymentReconciliation, $validated) {

            $reconciliation = PaymentReconciliation::where(
                'id',
                $paymentReconciliation->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($reconciliation->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'reconciliation' => 'This reconciliation has already been reviewed or is not awaiting approval.',
                ]);
            }

            $reconciliation->update([
                'status' => 'approved',
                'manager_notes' => $validated['manager_notes'] ?? null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('accounting.payment_reconciliation.reviews')
            ->with('success', 'Payment reconciliation approved successfully.');
    }


    public function rejectPaymentReconciliation(Request $request, PaymentReconciliation $paymentReconciliation)
    {
        $validated = $request->validate([
            'manager_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($paymentReconciliation, $validated) {

            $reconciliation = PaymentReconciliation::where(
                'id',
                $paymentReconciliation->id
            )
                ->lockForUpdate()
                ->firstOrFail();

            if ($reconciliation->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'reconciliation' => 'This reconciliation has already been reviewed or is not awaiting approval.',
                ]);
            }

            $reconciliation->update([
                'status' => 'rejected',
                'manager_notes' => $validated['manager_notes'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()
            ->route('accounting.payment_reconciliation.reviews')
            ->with('success', 'Payment reconciliation rejected successfully.');
    }


    // Main Accounting Dashboard

    public function dashboard(Request $request)
    {

        // Validate filters
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
        ]);


        $activePharmacy = $request->attributes->get('activePharmacy');

        if (!$activePharmacy) {
            abort(403, 'No active pharmacy selected.');
        }

        $pharmacyId = $activePharmacy->id;

        /*
        |--------------------------------------------------------------------------
        | Determine Selected Period
        |--------------------------------------------------------------------------
        */

        if (!empty($validated['month'])) {

            // Monthly filter takes priority when selected
            $startDate = \Carbon\Carbon::createFromFormat(
                'Y-m',
                $validated['month']
            )->startOfMonth()->toDateString();

            $endDate = \Carbon\Carbon::createFromFormat(
                'Y-m',
                $validated['month']
            )->endOfMonth()->toDateString();

            $selectedMonth = $validated['month'];

            $fromDate = null;
            $toDate = null;

        } else {

            // Date range filter
            $fromDate = $validated['from_date'] ?? now()->startOfMonth()->toDateString();

            $toDate = $validated['to_date'] ?? now()->toDateString();

            if ($toDate < $fromDate) {
                throw ValidationException::withMessages([
                    'to_date' => 'The end date must be on or after the start date.',
                ]);
            }

            $startDate = $fromDate;
            $endDate = $toDate;

            $selectedMonth = null;
        }


        /*
        |--------------------------------------------------------------------------
        | DIGITAL PAYMENT RECONCILIATION STATISTICS
        |--------------------------------------------------------------------------
        */

        $paymentQuery = PaymentReconciliation::where('pharmacy_id', $pharmacyId)
                        ->whereBetween('reconciliation_date', [$startDate, $endDate]);

        $paymentStats = [
            'total' => (clone $paymentQuery)->count(),

            'pending' => (clone $paymentQuery)
                ->where('status', 'submitted')
                ->count(),

            'approved' => (clone $paymentQuery)
                ->where('status', 'approved')
                ->count(),

            'rejected' => (clone $paymentQuery)
                ->where('status', 'rejected')
                ->count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | CASH CLOSING STATISTICS
        |--------------------------------------------------------------------------
        */

        $cashQuery = CashClosing::where('pharmacy_id', $pharmacyId)
                                ->whereBetween('closing_date', [$startDate, $endDate]);

        $cashStats = [
            'total' => (clone $cashQuery)->count(),

            'pending' => (clone $cashQuery)
                ->where('status', 'submitted')
                ->count(),

            'approved' => (clone $cashQuery)
                ->where('status', 'approved')
                ->count(),

            'rejected' => (clone $cashQuery)
                ->where('status', 'rejected')
                ->count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | RECENT DIGITAL RECONCILIATIONS
        |--------------------------------------------------------------------------
        */

        $recentPaymentReconciliations = PaymentReconciliation::with([
            'creator',
            'reviewer'
        ])
            ->where('pharmacy_id', $pharmacyId)
            ->whereBetween('reconciliation_date', [$startDate, $endDate])
            ->orderByDesc('reconciliation_date')
            ->orderByDesc('id')
            ->take(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | RECENT CASH CLOSINGS
        |--------------------------------------------------------------------------
        */

        $recentCashClosings = CashClosing::with([
            'creator',
            'reviewer'
        ])
            ->where('pharmacy_id', $pharmacyId)
            ->whereBetween('closing_date', [$startDate, $endDate])
            ->orderByDesc('closing_date')
            ->take(5)
            ->get();


        return view('accounting.dashboard', compact(
            'paymentStats',
            'cashStats',
            'recentPaymentReconciliations',
            'recentCashClosings',
            'fromDate',
            'toDate',
            'selectedMonth',
            'startDate',
            'endDate'
        ));
    }

}
