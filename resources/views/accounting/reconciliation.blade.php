@extends('layouts.app_layout')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Payment Reconciliation</h4>
            <p class="text-muted mb-0">
                Monitor CASH, BANK and LIPA HAPA transactions.
            </p>
        </div>

        <a href="{{ route('accounting.cash_closing.create') }}"
        class="btn btn-success">

            <i class="fas fa-cash-register"></i>
            Daily Cash Closing

        </a>   

    </div>

    {{-- DATE FILTER --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <form method="GET"
                  action="{{ route('accounting.reconciliation') }}">

                <div class="row align-items-end">

                    <div class="col-md-4 mb-3">
                        <label class="form-label">From Date</label>

                        <input type="date"
                               name="from_date"
                               class="form-control"
                               value="{{ $fromDate }}">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">To Date</label>

                        <input type="date"
                               name="to_date"
                               class="form-control"
                               value="{{ $toDate }}">
                    </div>

                    <div class="col-md-4 mb-3">

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i>
                            Filter
                        </button>

                        <a href="{{ route('accounting.reconciliation') }}"
                           class="btn btn-secondary">
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="row">

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Total Sales Received</h6>

                    <h4 class="text-success">
                        {{ number_format($totalSales, 2) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Supplier Payments</h6>

                    <h4 class="text-danger">
                        {{ number_format($totalSupplierPayments, 2) }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h6 class="text-muted">Net Recorded Movement</h6>

                    <h4 class="text-primary">
                        {{ number_format($totalNetMovement, 2) }}
                    </h4>
                </div>
            </div>
        </div>

    </div>

    {{-- PAYMENT METHOD SUMMARY --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Payment Method Summary</h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-light">
                        <tr>
                            <th>Payment Method</th>
                            <th class="text-end">Sales Received</th>
                            <th class="text-end">Supplier Payments</th>
                            <th class="text-end">Net Movement</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($reconciliation as $method => $data)

                            <tr>
                                <td>
                                    <strong>
                                        {{ str_replace('_', ' ', $method) }}
                                    </strong>
                                </td>

                                <td class="text-end">
                                    {{ number_format($data['sales'], 2) }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($data['supplier_payments'], 2) }}
                                </td>

                                <td class="text-end fw-bold">
                                    {{ number_format($data['net_movement'], 2) }}
                                </td>
                            </tr>

                        @endforeach

                    </tbody>

                    <tfoot class="table-light fw-bold">

                        <tr>
                            <td>TOTAL</td>

                            <td class="text-end">
                                {{ number_format($totalSales, 2) }}
                            </td>

                            <td class="text-end">
                                {{ number_format($totalSupplierPayments, 2) }}
                            </td>

                            <td class="text-end">
                                {{ number_format($totalNetMovement, 2) }}
                            </td>
                        </tr>

                    </tfoot>

                </table>

            </div>

        </div>

    </div>

    {{-- CASH CLOSING HISTORY --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Daily Cash Closing History</h5>
        </div>

        <div class="card-body">

            @if($cashClosings->count() > 0)

                <div class="table-responsive">

                    <table class="table table-bordered table-hover">

                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Expected Cash</th>
                                <th>Actual Cash</th>
                                <th>Variance</th>
                                <th>Status</th>
                                <th>Created By</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($cashClosings as $closing)

                                <tr>
                                    <td>
                                        {{ $closing->closing_date->format('d M Y') }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($closing->expected_cash, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ $closing->actual_cash !== null
                                            ? number_format($closing->actual_cash, 2)
                                            : 'Not counted' }}
                                    </td>

                                    <td class="text-end">
                                        {{ $closing->variance !== null
                                            ? number_format($closing->variance, 2)
                                            : '-' }}
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ ucfirst($closing->status) }}
                                        </span>
                                    </td>

                                    <td>
                                        {{ $closing->creator?->name ?? 'N/A' }}
                                    </td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                <p class="text-muted mb-0">
                    No cash closing records found for this period.
                </p>

            @endif

        </div>

    </div>

    {{-- BANK AND LIPA HAPA RECONCILIATION HISTORY --}}
    <div class="card shadow-sm">

        <div class="card-header bg-white">
            <h5 class="mb-0">External Payment Reconciliation History</h5>
        </div>

        <div class="card-body">

            @if($reconciliationHistory->count() > 0)

                <div class="table-responsive">

                    <table class="table table-bordered table-hover">

                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Payment Method</th>
                                <th>System Amount</th>
                                <th>Verified Amount</th>
                                <th>Variance</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($reconciliationHistory as $record)

                                <tr>
                                    <td>
                                        {{ $record->reconciliation_date->format('d M Y') }}
                                    </td>

                                    <td>
                                        {{ str_replace('_', ' ', $record->payment_method) }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format($record->system_amount, 2) }}
                                    </td>

                                    <td class="text-end">
                                        {{ $record->verified_amount !== null
                                            ? number_format($record->verified_amount, 2)
                                            : 'Pending' }}
                                    </td>

                                    <td class="text-end">
                                        {{ $record->variance !== null
                                            ? number_format($record->variance, 2)
                                            : '-' }}
                                    </td>

                                    <td>
                                        <span class="badge bg-secondary">
                                            {{ ucfirst($record->status) }}
                                        </span>
                                    </td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                <p class="text-muted mb-0">
                    No external reconciliation records found.
                </p>

            @endif

        </div>

    </div>

</div>

@endsection