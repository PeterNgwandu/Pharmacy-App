@extends('layouts.app_layout')

@section('content')

<div class="container-fluid">

    {{-- PAGE HEADER --}}
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Manual Payment Reconciliation</h4>

            <p class="text-muted mb-0">
                Compare system transactions against external statements.
            </p>
        </div>

        <a href="{{ route('accounting.reconciliation') }}"
            class="btn btn-secondary">

            <i class="fas fa-arrow-left"></i>
            Back

        </a>

    </div>


    {{-- VALIDATION ERRORS --}}
    @if($errors->any())

        <div class="alert alert-danger alert-dismissible fade show">

            <strong>Please correct the following:</strong>

            <ul class="mb-0 mt-2">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    @endif


    {{-- SELECTION FORM --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">
                <i class="fas fa-filter"></i>
                Select Transactions
            </h5>

        </div>


        <div class="card-body">

            <form method="GET"
                action="{{ route('accounting.payment_reconciliation.create') }}">

                <div class="row">

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Reconciliation Date
                        </label>

                        <input
                            type="date"
                            name="reconciliation_date"
                            class="form-control"
                            value="{{ $date }}"
                            max="{{ now()->toDateString() }}"
                            required>

                    </div>


                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Payment Method
                        </label>

                        <select
                            name="payment_method"
                            class="form-select"
                            required>

                            <option value="BANK"
                                {{ $paymentMethod === 'BANK' ? 'selected' : '' }}>
                                BANK
                            </option>

                            <option value="LIPA_HAPA"
                                {{ $paymentMethod === 'LIPA_HAPA' ? 'selected' : '' }}>
                                LIPA HAPA
                            </option>

                        </select>

                    </div>


                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Transaction Type
                        </label>

                        <select
                            name="transaction_type"
                            class="form-select"
                            required>

                            <option value="SALES"
                                {{ $transactionType === 'SALES' ? 'selected' : '' }}>
                                Customer Sales
                            </option>

                            <option value="SUPPLIER_PAYMENTS"
                                {{ $transactionType === 'SUPPLIER_PAYMENTS' ? 'selected' : '' }}>
                                Supplier Payments
                            </option>

                        </select>

                    </div>

                </div>


                <button type="submit" class="btn btn-primary">

                    <i class="fas fa-search"></i>
                    Retrieve Transactions

                </button>

            </form>

        </div>

    </div>


    {{-- EXISTING RECONCILIATION CHECK --}}
    @if($existingReconciliation)

        <div class="alert alert-warning">

            <h5>
                <i class="fas fa-exclamation-triangle"></i>
                Reconciliation Already Exists
            </h5>

            A reconciliation record already exists for this date,
            payment method and transaction type.

            <hr>

            <div class="row">

                <div class="col-md-3">
                    <strong>System Amount</strong>

                    <p>
                        {{ number_format($existingReconciliation->system_amount, 2) }}
                    </p>
                </div>

                <div class="col-md-3">
                    <strong>Verified Amount</strong>

                    <p>
                        {{ number_format($existingReconciliation->verified_amount, 2) }}
                    </p>
                </div>

                <div class="col-md-3">
                    <strong>Variance</strong>

                    <p>
                        {{ number_format($existingReconciliation->variance, 2) }}
                    </p>
                </div>

                <div class="col-md-3">
                    <strong>Status</strong>

                    <p>
                        <span class="badge bg-warning text-dark">
                            {{ ucfirst($existingReconciliation->status) }}
                        </span>
                    </p>
                </div>

            </div>

            <p class="mb-0">
                You cannot create another record for the same date,
                payment method and transaction type.
            </p>

        </div>

    @else


        {{-- SYSTEM AMOUNT --}}
        <div class="card shadow-sm mb-4">

            <div class="card-header bg-primary text-white">

                <h5 class="mb-0">
                    <i class="fas fa-database"></i>
                    System Transaction Summary
                </h5>

            </div>


            <div class="card-body">

                <div class="row">

                    <div class="col-md-4 mb-3">

                        <small class="text-muted">
                            Reconciliation Date
                        </small>

                        <h5>
                            {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                        </h5>

                    </div>


                    <div class="col-md-4 mb-3">

                        <small class="text-muted">
                            Payment Method
                        </small>

                        <h5>
                            {{ str_replace('_', ' ', $paymentMethod) }}
                        </h5>

                    </div>


                    <div class="col-md-4 mb-3">

                        <small class="text-muted">
                            Transaction Type
                        </small>

                        <h5>
                            {{ $transactionType === 'SALES' ? 'Customer Sales' : 'Supplier Payments' }}
                        </h5>

                    </div>


                    <div class="col-md-12">

                        <div class="alert alert-info mb-0">

                            <small>System Amount</small>

                            <h3 class="mb-0 fw-bold">
                                TZS {{ number_format($systemAmount, 2) }}
                            </h3>

                            <small>
                                Automatically retrieved from pharmacy records.
                            </small>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        {{-- VERIFICATION FORM --}}
        <div class="card shadow-sm">

            <div class="card-header">

                <h5 class="mb-0">
                    <i class="fas fa-file-invoice-dollar"></i>
                    External Statement Verification
                </h5>

            </div>


            <div class="card-body">

                <form
                    action="{{ route('accounting.payment_reconciliation.store') }}"
                    method="POST"
                    id="reconciliationForm">

                    @csrf


                    <input type="hidden"
                        name="reconciliation_date"
                        value="{{ $date }}">

                    <input type="hidden"
                        name="payment_method"
                        value="{{ $paymentMethod }}">

                    <input type="hidden"
                        name="transaction_type"
                        value="{{ $transactionType }}">


                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                System Amount
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="{{ number_format($systemAmount, 2) }}"
                                readonly>

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Verified Amount
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="number"
                                name="verified_amount"
                                id="verified_amount"
                                class="form-control"
                                step="0.01"
                                min="0"
                                value="{{ old('verified_amount') }}"
                                placeholder="Enter amount from external statement"
                                required>

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Statement / Settlement Reference
                            </label>

                            <input
                                type="text"
                                name="external_reference"
                                class="form-control"
                                maxlength="255"
                                value="{{ old('external_reference') }}"
                                placeholder="Enter statement or settlement reference">

                        </div>


                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Accountant's Notes / Explanation

                                <span class="text-danger">*</span>
                            </label>

                            <textarea
                                name="notes"
                                id="reconciliation_notes"
                                class="form-control"
                                rows="3"
                                maxlength="2000"
                                placeholder="Explain any difference between the two amounts...">{{ old('notes') }}</textarea>

                            <small class="text-muted">
                                Required when the verified amount differs from the system amount.
                            </small>

                        </div>

                    </div>


                    <div class="alert alert-light border">

                        <div class="row">

                            <div class="col-md-6">

                                <small class="text-muted">
                                    Calculated Variance
                                </small>

                                <h4 id="variancePreview" class="mb-0">
                                    0.00
                                </h4>

                            </div>


                            <div class="col-md-6">

                                <small class="text-muted">
                                    Reconciliation Result
                                </small>

                                <h5 id="varianceStatus" class="mb-0 text-muted">
                                    Awaiting Verification
                                </h5>

                            </div>

                        </div>

                    </div>


                    <div class="d-flex justify-content-end">

                        <button type="submit"
                            class="btn btn-success"
                            id="submitReconciliation">

                            <i class="fas fa-paper-plane"></i>
                            Submit for Manager Review

                        </button>

                    </div>

                </form>

            </div>

        </div>

    @endif

</div>


{{-- LIVE VARIANCE CALCULATION --}}
@if(!$existingReconciliation)

<script>

document.addEventListener('DOMContentLoaded', function () {

    const systemAmount = {{ (float) $systemAmount }};

    const verifiedInput = document.getElementById('verified_amount');

    const variancePreview = document.getElementById('variancePreview');

    const varianceStatus = document.getElementById('varianceStatus');

    const notesInput = document.getElementById('reconciliation_notes');

    const form = document.getElementById('reconciliationForm');


    function calculateVariance() {

        const verifiedAmount = parseFloat(verifiedInput.value) || 0;

        const variance = Math.round((verifiedAmount - systemAmount) * 100) / 100;

        variancePreview.textContent = variance.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });


        if (verifiedInput.value === '') {

            varianceStatus.textContent = 'Awaiting Verification';

            varianceStatus.className = 'mb-0 text-muted';

        } else if (variance < 0) {

            varianceStatus.textContent = 'Shortfall';

            varianceStatus.className = 'mb-0 text-danger';

        } else if (variance > 0) {

            varianceStatus.textContent = 'Excess';

            varianceStatus.className = 'mb-0 text-success';

        } else {

            varianceStatus.textContent = 'Matched';

            varianceStatus.className = 'mb-0 text-primary';

        }

    }


    verifiedInput.addEventListener('input', calculateVariance);


    form.addEventListener('submit', function (e) {

        const verifiedAmount = parseFloat(verifiedInput.value);

        const variance = Math.round((verifiedAmount - systemAmount) * 100) / 100;

        if (variance !== 0 && !notesInput.value.trim()) {

            e.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Explanation Required',
                text: 'Please explain the difference between the system amount and verified amount.',
                confirmButtonColor: '#dc3545'
            });

            notesInput.focus();

            return;
        }


        e.preventDefault();

        Swal.fire({
            title: 'Submit Reconciliation?',
            text: 'This reconciliation will be submitted for manager review.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Submit',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {

            if (result.isConfirmed) {

                form.submit();

            }

        });

    });


    calculateVariance();

});

</script>

@endif

@endsection