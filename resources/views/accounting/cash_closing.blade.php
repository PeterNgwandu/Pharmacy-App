@extends('layouts.app_layout')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Daily Cash Closing</h4>

            <p class="text-muted mb-0">
                Reconcile physical cash against recorded transactions.
            </p>
        </div>

        <a href="{{ route('accounting.reconciliation') }}"
           class="btn btn-secondary">

            <i class="fas fa-arrow-left"></i>
            Back to Reconciliation

        </a>

    </div>


    {{-- DATE SELECTION --}}
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="GET"
                  action="{{ route('accounting.cash_closing.create') }}">

                <div class="row align-items-end">

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Business Date
                        </label>

                        <input type="date"
                               name="closing_date"
                               class="form-control"
                               value="{{ $closingDate }}"
                               max="{{ now()->toDateString() }}">

                    </div>

                    <div class="col-md-3 mb-3">

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="fas fa-search"></i>
                            Load Transactions

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>


    @if($existingClosing)

        <div class="alert alert-warning">

            <h5>
                <i class="fas fa-exclamation-triangle"></i>
                Cash Closing Already Exists
            </h5>

            A cash closing has already been created for
            <strong>
                {{ $existingClosing->closing_date->format('d M Y') }}
            </strong>.

            <hr>

            <div class="row">

                <div class="col-md-3">
                    <strong>Expected Cash</strong>
                    <p>
                        {{ number_format($existingClosing->expected_cash, 2) }}
                    </p>
                </div>

                <div class="col-md-3">
                    <strong>Actual Cash</strong>
                    <p>
                        {{ $existingClosing->actual_cash !== null
                            ? number_format($existingClosing->actual_cash, 2)
                            : 'Not counted' }}
                    </p>
                </div>

                <div class="col-md-3">
                    <strong>Variance</strong>
                    <p>
                        {{ $existingClosing->variance !== null
                            ? number_format($existingClosing->variance, 2)
                            : '-' }}
                    </p>
                </div>

                <div class="col-md-3">
                    <strong>Status</strong>
                    <p>
                        <span class="badge bg-secondary">
                            {{ ucfirst($existingClosing->status) }}
                        </span>
                    </p>
                </div>

            </div>

        </div>

    @else


        {{-- TRANSACTION SUMMARY --}}

        <div class="card shadow-sm mb-4">

            <div class="card-header bg-white">

                <h5 class="mb-0">
                    Cash Transaction Summary
                </h5>

            </div>

            <div class="card-body">

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <div class="border rounded p-3">

                            <h6 class="text-muted">
                                Cash Sales
                            </h6>

                            <h4 class="text-success">
                                {{ number_format($summary['cash_sales'], 2) }}
                            </h4>

                        </div>

                    </div>


                    <div class="col-md-6 mb-3">

                        <div class="border rounded p-3">

                            <h6 class="text-muted">
                                Cash Supplier Payments
                            </h6>

                            <h4 class="text-danger">
                                {{ number_format($summary['cash_payments'], 2) }}
                            </h4>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        {{-- CASH CLOSING FORM --}}

        <div class="card shadow-sm">

            <div class="card-header bg-white">

                <h5 class="mb-0">
                    Cash Closing Details
                </h5>

            </div>


            <div class="card-body">

                <form method="POST"
                      action="{{ route('accounting.cash_closing.store') }}">

                    @csrf

                    <input type="hidden"
                           name="closing_date"
                           value="{{ $closingDate }}">


                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Opening Cash (TZS)
                            </label>

                            <input type="number"
                                   name="opening_cash"
                                   id="opening_cash"
                                   class="form-control"
                                   min="0"
                                   step="0.01"
                                   value="{{ old('opening_cash', 0) }}"
                                   required>

                            @error('opening_cash')
                                <small class="text-danger">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Actual Cash Counted (TZS)
                            </label>

                            <input type="number"
                                   name="actual_cash"
                                   id="actual_cash"
                                   class="form-control"
                                   min="0"
                                   step="0.01"
                                   value="{{ old('actual_cash') }}"
                                   required>

                            @error('actual_cash')
                                <small class="text-danger">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>


                    <hr>


                    {{-- EXPECTED CASH CALCULATION --}}

                    <h5 class="mb-3">
                        Expected Cash Calculation
                    </h5>


                    <div class="table-responsive">

                        <table class="table table-bordered">

                            <tbody>

                                <tr>
                                    <td>Opening Cash</td>

                                    <td class="text-end"
                                        id="display_opening">

                                        0.00

                                    </td>
                                </tr>


                                <tr>
                                    <td>Cash Sales</td>

                                    <td class="text-end text-success">

                                        {{ number_format($summary['cash_sales'], 2) }}

                                    </td>
                                </tr>


                                <tr>
                                    <td>Cash Supplier Payments</td>

                                    <td class="text-end text-danger">

                                        ({{ number_format($summary['cash_payments'], 2) }})

                                    </td>
                                </tr>


                                <tr class="table-light fw-bold">

                                    <td>
                                        Expected Closing Cash
                                    </td>

                                    <td class="text-end"
                                        id="expected_cash">

                                        0.00

                                    </td>

                                </tr>


                                <tr>

                                    <td>
                                        Actual Cash Counted
                                    </td>

                                    <td class="text-end"
                                        id="display_actual">

                                        0.00

                                    </td>

                                </tr>


                                <tr class="fw-bold">

                                    <td>
                                        Cash Variance
                                    </td>

                                    <td class="text-end"
                                        id="cash_variance">

                                        0.00

                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>


                    {{-- VARIANCE EXPLANATION --}}

                    <div class="mb-3">

                        <label class="form-label">
                            Variance Explanation
                        </label>

                        <textarea name="variance_explanation"
                                  id="variance_explanation"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Explain any cash shortage or surplus...">{{ old('variance_explanation') }}</textarea>

                        <small class="text-muted">
                            An explanation is mandatory if the cash does not balance.
                        </small>

                        @error('variance_explanation')

                            <div class="text-danger">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>


                    <div class="alert alert-info">

                        <i class="fas fa-info-circle"></i>

                        The system automatically retrieves cash sales and
                        supplier payments. These amounts cannot be manually
                        changed during cash closing.

                    </div>


                    <div class="d-flex justify-content-end">

                        <button type="submit"
                                class="btn btn-success">

                            <i class="fas fa-check-circle"></i>

                            Submit Cash Closing

                        </button>

                    </div>

                </form>

            </div>

        </div>

    @endif

</div>


{{-- LIVE CASH CALCULATION --}}

<script>

document.addEventListener('DOMContentLoaded', function () {

    const openingCash = document.getElementById('opening_cash');

    const actualCash = document.getElementById('actual_cash');

    const displayOpening = document.getElementById('display_opening');

    const displayActual = document.getElementById('display_actual');

    const expectedCashDisplay = document.getElementById('expected_cash');

    const varianceDisplay = document.getElementById('cash_variance');


    if (!openingCash || !actualCash) {
        return;
    }


    const cashSales = {{ $summary['cash_sales'] }};

    const cashPayments = {{ $summary['cash_payments'] }};


    function formatAmount(amount) {

        return amount.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

    }


    function calculateCash() {

        const opening = parseFloat(openingCash.value) || 0;

        const actual = parseFloat(actualCash.value) || 0;


        const expected = opening + cashSales - cashPayments;

        const variance = actual - expected;


        displayOpening.textContent = formatAmount(opening);

        displayActual.textContent = formatAmount(actual);

        expectedCashDisplay.textContent = formatAmount(expected);

        varianceDisplay.textContent = formatAmount(variance);


        if (variance < -0.001) {

            varianceDisplay.className = 'text-end text-danger fw-bold';

        } else if (variance > 0.001) {

            varianceDisplay.className = 'text-end text-success fw-bold';

        } else {

            varianceDisplay.className = 'text-end text-primary fw-bold';

        }

    }


    openingCash.addEventListener('input', calculateCash);

    actualCash.addEventListener('input', calculateCash);


    calculateCash();

});

</script>

@endsection