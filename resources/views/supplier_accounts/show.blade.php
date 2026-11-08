@extends('layouts.app_layout')

@section('content')

<div class="container-fluid">


{{-- Page Header --}}
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Supplier Account Details</h3>
        <p class="text-muted mb-0">
            View supplier purchases, payments, and outstanding balances.
        </p>
    </div>

    <a href="{{ route('supplier_accounts.index') }}"
       class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Supplier Accounts
    </a>
</div>


{{-- Supplier Information --}}
<div class="card shadow-sm mb-4">

    <div class="card-header bg-white">
        <h5 class="mb-0">Supplier Information</h5>
    </div>

    <div class="card-body">

        <div class="row">

            <div class="col-md-4 mb-3">
                <label class="text-muted small">Supplier Name</label>
                <h6>{{ $supplier->name }}</h6>
            </div>

            <div class="col-md-4 mb-3">
                <label class="text-muted small">Phone Number</label>
                <h6>{{ $supplier->phone ?: 'Not provided' }}</h6>
            </div>

            <div class="col-md-4 mb-3">
                <label class="text-muted small">Email Address</label>
                <h6>{{ $supplier->email ?: 'Not provided' }}</h6>
            </div>

            <div class="col-md-8 mb-3">
                <label class="text-muted small">Address</label>
                <h6>{{ $supplier->address ?: 'Not provided' }}</h6>
            </div>

            <div class="col-md-4 mb-3">
                <label class="text-muted small">Account Status</label>

                @if ($supplier->status)
                    <div>
                        <span class="badge bg-success">Active</span>
                    </div>
                @else
                    <div>
                        <span class="badge bg-danger">Inactive</span>
                    </div>
                @endif
            </div>

        </div>

    </div>
</div>


{{-- Account Summary --}}
<div class="row mb-4">

    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <p class="text-muted mb-1">Total Purchases</p>

                        <h4 class="mb-0">
                            TZS {{ number_format($totalPurchases, 2) }}
                        </h4>
                    </div>

                    <i class="bi bi-cart-check fs-1 text-primary"></i>

                </div>
            </div>
        </div>
    </div>


    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <p class="text-muted mb-1">Total Paid</p>

                        <h4 class="mb-0 text-success">
                            TZS {{ number_format($totalPaid, 2) }}
                        </h4>
                    </div>

                    <i class="bi bi-cash-stack fs-1 text-success"></i>

                </div>
            </div>
        </div>
    </div>


    <div class="col-md-4 mb-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <p class="text-muted mb-1">Outstanding Balance</p>

                        <h4 class="mb-0 text-danger">
                            TZS {{ number_format($outstandingBalance, 2) }}
                        </h4>
                    </div>

                    <i class="bi bi-wallet2 fs-1 text-danger"></i>

                </div>
            </div>
        </div>
    </div>

</div>


{{-- Purchase History --}}
<div class="card shadow-sm mb-4">

    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Purchase History</h5>

        <span class="badge bg-primary">
            {{ $supplier->purchases->count() }} Purchases
        </span>
    </div>

    <div class="card-body">

        @if ($supplier->purchases->isEmpty())

            <div class="alert alert-info mb-0">
                No purchases have been recorded for this supplier.
            </div>

        @else

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Purchase Number</th>
                            <th>Purchase Date</th>
                            <th class="text-end">Purchase Amount</th>
                            <th class="text-end">Total Paid</th>
                            <th class="text-end">Outstanding</th>
                            <th>Payment Status</th>
                            <th>Receiving Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($supplier->purchases as $purchase)

                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    <strong>
                                        {{ $purchase->purchase_number }}
                                    </strong>
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d M Y') }}
                                </td>

                                <td class="text-end">
                                    {{ number_format((float) $purchase->total_amount, 2) }}
                                </td>

                                <td class="text-end text-success">
                                    {{ number_format($purchase->total_paid, 2) }}
                                </td>

                                <td class="text-end text-danger">
                                    {{ number_format($purchase->outstanding_balance, 2) }}
                                </td>

                                <td>
                                    @if ($purchase->payment_status === 'Paid')
                                        <span class="badge bg-success">
                                            Paid
                                        </span>
                                    @elseif ($purchase->payment_status === 'Partially Paid')
                                        <span class="badge bg-warning text-dark">
                                            Partially Paid
                                        </span>
                                    @else
                                        <span class="badge bg-danger">
                                            Unpaid
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if ($purchase->status === 'Received')
                                        <span class="badge bg-success">
                                            Received
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            {{ $purchase->status }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('purchases.show', $purchase->id) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>

                            </tr>

                            {{-- Payment History for This Purchase --}}
                            <tr class="table-light">
                                <td colspan="9">

                                    <div class="p-2">

                                        <h6 class="mb-3">
                                            <i class="bi bi-clock-history"></i>
                                            Payment History —
                                            {{ $purchase->purchase_number }}
                                        </h6>

                                        @if ($purchase->payments->isEmpty())

                                            <p class="text-muted mb-2">
                                                No payments have been recorded for this purchase.
                                            </p>

                                        @else

                                            <div class="table-responsive">

                                                <table class="table table-sm table-bordered bg-white mb-2">

                                                    <thead>
                                                        <tr>
                                                            <th>Payment Date</th>
                                                            <th>Payment Method</th>
                                                            <th>Reference</th>
                                                            <th class="text-end">Amount (TZS)</th>
                                                            <th>Recorded By</th>
                                                            <th>Notes</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>

                                                        @foreach ($purchase->payments->sortByDesc('payment_date') as $payment)

                                                            <tr>
                                                                <td>
                                                                    {{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}
                                                                </td>

                                                                <td>
                                                                    {{ str_replace('_', ' ', $payment->payment_method) }}
                                                                </td>

                                                                <td>
                                                                    {{ $payment->payment_reference ?: '—' }}
                                                                </td>

                                                                <td class="text-end">
                                                                    {{ number_format((float) $payment->amount, 2) }}
                                                                </td>

                                                                <td>
                                                                    {{ $payment->creator?->name ?? 'Unknown' }}
                                                                </td>

                                                                <td>
                                                                    {{ $payment->notes ?: '—' }}
                                                                </td>
                                                            </tr>

                                                        @endforeach

                                                    </tbody>

                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="3" class="text-end">
                                                                Total Paid
                                                            </th>

                                                            <th class="text-end text-success">
                                                                {{ number_format($purchase->total_paid, 2) }}
                                                            </th>

                                                            <th colspan="2"></th>
                                                        </tr>
                                                    </tfoot>

                                                </table>

                                            </div>

                                        @endif

                                    </div>

                                </td>
                            </tr>

                        @endforeach

                    </tbody>

                    <tfoot class="table-light">

                        <tr>
                            <th colspan="3" class="text-end">
                                ACCOUNT TOTALS
                            </th>

                            <th class="text-end">
                                {{ number_format($totalPurchases, 2) }}
                            </th>

                            <th class="text-end text-success">
                                {{ number_format($totalPaid, 2) }}
                            </th>

                            <th class="text-end text-danger">
                                {{ number_format($outstandingBalance, 2) }}
                            </th>

                            <th colspan="3"></th>
                        </tr>

                    </tfoot>

                </table>

            </div>

        @endif

    </div>
</div>


</div>

@endsection
