
@extends('layouts.app_layout')

@section('content')

<div class="container-fluid py-4">

    {{-- PAGE HEADING --}}

    <div class="mb-4">
        <h4 class="mb-1">Accounting Dashboard</h4>
        <p class="text-muted mb-0">
            Monitor cash closings and digital payment reconciliations.
        </p>
    </div>


    {{-- DASHBOARD FILTERS --}}

    <div class="card shadow-sm border rounded-3 mb-4">

        <div class="card-header bg-white py-3">
            <h6 class="mb-0 fw-semibold">
                <i class="fas fa-filter text-muted me-2"></i>
                Dashboard Filters
            </h6>
        </div>

        <div class="card-body">

            <div class="row">

                {{-- MONTH FILTER --}}

                <div class="col-md-5 mb-3">

                    <form method="GET" action="{{ route('accounting.dashboard') }}">

                        <label class="form-label text-muted">
                            Filter by Month
                        </label>

                        <div class="input-group">

                            <input type="month"
                                   name="month"
                                   class="form-control"
                                   value="{{ $selectedMonth ?? now()->format('Y-m') }}"
                                   required>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>
                                Apply
                            </button>

                        </div>

                    </form>

                </div>


                {{-- DATE RANGE FILTER --}}

                <div class="col-md-7 mb-3">

                    <form method="GET" action="{{ route('accounting.dashboard') }}">

                        <label class="form-label text-muted">
                            Filter by Date Range
                        </label>

                        <div class="row">

                            <div class="col-md-4 mb-2">
                                <input type="date"
                                       name="from_date"
                                       class="form-control"
                                       value="{{ $fromDate }}"
                                       required>
                            </div>

                            <div class="col-md-4 mb-2">
                                <input type="date"
                                       name="to_date"
                                       class="form-control"
                                       value="{{ $toDate }}"
                                       required>
                            </div>

                            <div class="col-md-4 mb-2">
                                <button type="submit"
                                        class="btn btn-success w-100">
                                    <i class="fas fa-filter me-1"></i>
                                    Apply
                                </button>
                            </div>

                        </div>

                    </form>

                </div>

            </div>


            {{-- SELECTED PERIOD --}}

            <div class="border-top pt-3 mt-2">

                <span class="text-muted">
                    Currently displaying:
                </span>

                <strong class="ms-1">
                    {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}
                    -
                    {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                </strong>

                <a href="{{ route('accounting.dashboard') }}"
                   class="btn btn-sm btn-outline-secondary ms-2">
                    <i class="fas fa-redo me-1"></i>
                    Reset
                </a>

            </div>

        </div>

    </div>


    {{-- DIGITAL PAYMENT RECONCILIATION SUMMARY --}}

    <div class="mb-3">

        <h5 class="fw-semibold mb-1">
            <i class="fas fa-credit-card text-muted me-2"></i>
            Digital Payment Reconciliation
        </h5>

        <small class="text-muted">
            Overview of digital payment reconciliation activities.
        </small>

    </div>


    <div class="row mb-4">

        {{-- TOTAL --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Total Reconciliations
                    </h6>

                    <h3 class="fw-semibold mb-0">
                        {{ $paymentStats['total'] }}
                    </h3>

                </div>

            </div>

        </div>


        {{-- PENDING --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Pending Review
                    </h6>

                    <h3 class="fw-semibold text-warning mb-0">
                        {{ $paymentStats['pending'] }}
                    </h3>

                </div>

            </div>

        </div>


        {{-- APPROVED --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Approved
                    </h6>

                    <h3 class="fw-semibold text-success mb-0">
                        {{ $paymentStats['approved'] }}
                    </h3>

                </div>

            </div>

        </div>


        {{-- REJECTED --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Rejected
                    </h6>

                    <h3 class="fw-semibold text-danger mb-0">
                        {{ $paymentStats['rejected'] }}
                    </h3>

                </div>

            </div>

        </div>

    </div>


    {{-- CASH CLOSING SUMMARY --}}

    <div class="mb-3">

        <h5 class="fw-semibold mb-1">
            <i class="fas fa-money-bill-wave text-muted me-2"></i>
            Cash Closing Summary
        </h5>

        <small class="text-muted">
            Overview of daily cash closing activities.
        </small>

    </div>


    <div class="row mb-4">

        {{-- TOTAL --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Total Cash Closings
                    </h6>

                    <h3 class="fw-semibold mb-0">
                        {{ $cashStats['total'] }}
                    </h3>

                </div>

            </div>

        </div>


        {{-- PENDING --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Pending Review
                    </h6>

                    <h3 class="fw-semibold text-warning mb-0">
                        {{ $cashStats['pending'] }}
                    </h3>

                </div>

            </div>

        </div>


        {{-- APPROVED --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Approved
                    </h6>

                    <h3 class="fw-semibold text-success mb-0">
                        {{ $cashStats['approved'] }}
                    </h3>

                </div>

            </div>

        </div>


        {{-- REJECTED --}}

        <div class="col-md-3 mb-3">

            <div class="card shadow-sm border rounded-3 h-100">

                <div class="card-body">

                    <h6 class="text-muted fw-normal mb-2">
                        Rejected
                    </h6>

                    <h3 class="fw-semibold text-danger mb-0">
                        {{ $cashStats['rejected'] }}
                    </h3>

                </div>

            </div>

        </div>

    </div>


    {{-- RECENT DIGITAL RECONCILIATIONS --}}

    <div class="card shadow-sm border rounded-3 mb-4">

        <div class="card-header bg-white py-3">

            <h6 class="mb-0 fw-semibold">
                <i class="fas fa-list text-muted me-2"></i>
                Recent Digital Payment Reconciliations
            </h6>

        </div>


        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Transaction Type</th>
                            <th class="text-end">System Amount</th>
                            <th class="text-end">Verified Amount</th>
                            <th class="text-end">Variance</th>
                            <th>Status</th>
                            <th>Created By</th>
                        </tr>

                    </thead>


                    <tbody>

                        @forelse($recentPaymentReconciliations as $reconciliation)

                            <tr>

                                <td>
                                    {{ \Carbon\Carbon::parse($reconciliation->reconciliation_date)->format('d M Y') }}
                                </td>

                                <td>
                                    {{ $reconciliation->payment_method }}
                                </td>

                                <td>
                                    {{ $reconciliation->transaction_type }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($reconciliation->system_amount, 2) }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($reconciliation->verified_amount, 2) }}
                                </td>

                                <td class="text-end
                                    {{ $reconciliation->variance < 0 ? 'text-danger' : ($reconciliation->variance > 0 ? 'text-success' : 'text-muted') }}">

                                    {{ number_format($reconciliation->variance, 2) }}

                                </td>

                                <td>

                                    @if($reconciliation->status === 'approved')

                                        <span class="badge bg-success-subtle text-success fw-normal">
                                            Approved
                                        </span>

                                    @elseif($reconciliation->status === 'rejected')

                                        <span class="badge bg-danger-subtle text-danger fw-normal">
                                            Rejected
                                        </span>

                                    @else

                                        <span class="badge bg-warning-subtle text-dark fw-normal">
                                            Pending
                                        </span>

                                    @endif

                                </td>

                                <td>
                                    {{ $reconciliation->creator->name ?? 'N/A' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    No digital reconciliations found for this period.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    {{-- RECENT CASH CLOSINGS --}}

    <div class="card shadow-sm border rounded-3 mb-4">

        <div class="card-header bg-white py-3">

            <h6 class="mb-0 fw-semibold">
                <i class="fas fa-cash-register text-muted me-2"></i>
                Recent Cash Closings
            </h6>

        </div>


        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th>Closing Date</th>
                            <th class="text-end">Opening Cash</th>
                            <th class="text-end">Cash Sales</th>
                            <th class="text-end">Cash Payments</th>
                            <th class="text-end">Expected Cash</th>
                            <th class="text-end">Actual Cash</th>
                            <th class="text-end">Variance</th>
                            <th>Status</th>
                            <th>Created By</th>
                        </tr>

                    </thead>


                    <tbody>

                        @forelse($recentCashClosings as $closing)

                            <tr>

                                <td>
                                    {{ \Carbon\Carbon::parse($closing->closing_date)->format('d M Y') }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($closing->opening_cash, 2) }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($closing->cash_sales, 2) }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($closing->cash_payments, 2) }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($closing->expected_cash, 2) }}
                                </td>

                                <td class="text-end">
                                    {{ number_format($closing->actual_cash, 2) }}
                                </td>

                                <td class="text-end
                                    {{ $closing->variance < 0 ? 'text-danger' : ($closing->variance > 0 ? 'text-success' : 'text-muted') }}">

                                    {{ number_format($closing->variance, 2) }}

                                </td>

                                <td>

                                    @if($closing->status === 'approved')

                                        <span class="badge bg-success-subtle text-success fw-normal">
                                            Approved
                                        </span>

                                    @elseif($closing->status === 'rejected')

                                        <span class="badge bg-danger-subtle text-danger fw-normal">
                                            Rejected
                                        </span>

                                    @else

                                        <span class="badge bg-warning-subtle text-dark fw-normal">
                                            Pending
                                        </span>

                                    @endif

                                </td>

                                <td>
                                    {{ $closing->creator->name ?? 'N/A' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    No cash closings found for this period.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

@endsection
