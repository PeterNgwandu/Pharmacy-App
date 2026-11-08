@extends('layouts.app_layout')

@section('content')

<div class="container-fluid">


{{-- PAGE HEADER --}}
<div class="d-flex justify-content-between align-items-center mb-4">

    <div>
        <h4 class="mb-1">Payment Reconciliation Review</h4>
        <p class="text-muted mb-0">
            Review BANK and LIPA HAPA reconciliations.
        </p>
    </div>

    <a href="{{ route('accounting.reconciliation') }}"
        class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i>
        Back to Reconciliation
    </a>

</div>


{{-- SUCCESS MESSAGE --}}
@if(session('success'))

    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}

        <button type="button"
            class="btn-close"
            data-bs-dismiss="alert">
        </button>
    </div>

@endif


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


{{-- PENDING RECONCILIATIONS --}}
<div class="card shadow-sm mb-4">

    <div class="card-header bg-warning">

        <h5 class="mb-0">
            <i class="fas fa-clock"></i>
            Pending Reconciliations

            <span class="badge bg-dark">
                {{ $pendingReconciliations->count() }}
            </span>
        </h5>

    </div>


    <div class="card-body">

        @forelse($pendingReconciliations as $reconciliation)

            <div class="border rounded p-3 mb-4">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h5 class="mb-0">
                        {{ $reconciliation->reconciliation_date->format('d M Y') }}
                    </h5>

                    <span class="badge bg-warning text-dark">
                        Awaiting Approval
                    </span>

                </div>


                <div class="row">

                    <div class="col-md-3 mb-3">
                        <small class="text-muted">Payment Method</small>

                        <h5>
                            {{ str_replace('_', ' ', $reconciliation->payment_method) }}
                        </h5>
                    </div>


                    <div class="col-md-3 mb-3">
                        <small class="text-muted">Transaction Type</small>

                        <h5>
                            {{ $reconciliation->transaction_type === 'SALES'
                                ? 'Customer Sales'
                                : 'Supplier Payments' }}
                        </h5>
                    </div>


                    <div class="col-md-3 mb-3">
                        <small class="text-muted">System Amount</small>

                        <h5>
                            {{ number_format($reconciliation->system_amount, 2) }}
                        </h5>
                    </div>


                    <div class="col-md-3 mb-3">
                        <small class="text-muted">Verified Amount</small>

                        <h5>
                            {{ number_format($reconciliation->verified_amount, 2) }}
                        </h5>
                    </div>


                    <div class="col-md-3 mb-3">

                        <small class="text-muted">Variance</small>

                        <h5 class="
                            @if($reconciliation->variance < 0)
                                text-danger
                            @elseif($reconciliation->variance > 0)
                                text-success
                            @else
                                text-primary
                            @endif
                        ">
                            {{ number_format($reconciliation->variance, 2) }}
                        </h5>

                        @if($reconciliation->variance < 0)
                            <span class="badge bg-danger">Shortfall</span>
                        @elseif($reconciliation->variance > 0)
                            <span class="badge bg-success">Excess</span>
                        @else
                            <span class="badge bg-primary">Matched</span>
                        @endif

                    </div>


                    <div class="col-md-3 mb-3">

                        <small class="text-muted">Submitted By</small>

                        <h6>
                            {{ $reconciliation->creator->name ?? 'Unknown' }}
                        </h6>

                        <small class="text-muted">
                            {{ $reconciliation->submitted_at?->format('d M Y H:i') ?? '-' }}
                        </small>

                    </div>


                    <div class="col-md-6 mb-3">

                        <small class="text-muted">
                            Statement / Settlement Reference
                        </small>

                        <h6>
                            {{ $reconciliation->external_reference ?? '-' }}
                        </h6>

                    </div>

                </div>


                <hr>


                {{-- ACCOUNTANT NOTES --}}
                <div class="mb-3">

                    <label class="fw-bold">
                        Accountant's Notes / Explanation
                    </label>

                    <div class="bg-light rounded p-3">
                        {{ $reconciliation->notes ?: 'No notes provided.' }}
                    </div>

                </div>


                {{-- MANAGER ACTIONS --}}
                <div class="row">

                    {{-- APPROVE --}}
                    <div class="col-md-6">

                        <form
                            action="{{ route('accounting.payment_reconciliation.approve', $reconciliation->id) }}"
                            method="POST"
                            class="approve-reconciliation-form">

                            @csrf

                            <div class="mb-2">

                                <label class="form-label">
                                    Manager Notes
                                </label>

                                <textarea
                                    name="manager_notes"
                                    class="form-control"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Optional approval comments..."></textarea>

                            </div>

                            <button type="submit"
                                class="btn btn-success w-100">

                                <i class="fas fa-check-circle"></i>
                                Approve Reconciliation

                            </button>

                        </form>

                    </div>


                    {{-- REJECT --}}
                    <div class="col-md-6">

                        <form
                            action="{{ route('accounting.payment_reconciliation.reject', $reconciliation->id) }}"
                            method="POST"
                            class="reject-reconciliation-form">

                            @csrf

                            <div class="mb-2">

                                <label class="form-label">
                                    Rejection Reason
                                    <span class="text-danger">*</span>
                                </label>

                                <textarea
                                    name="manager_notes"
                                    class="form-control"
                                    rows="3"
                                    maxlength="2000"
                                    required
                                    placeholder="Explain why this reconciliation is being rejected..."></textarea>

                            </div>

                            <button type="submit"
                                class="btn btn-danger w-100">

                                <i class="fas fa-times-circle"></i>
                                Reject Reconciliation

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        @empty

            <div class="text-center py-5">

                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>

                <h5>No Pending Reconciliations</h5>

                <p class="text-muted mb-0">
                    There are currently no payment reconciliations awaiting approval.
                </p>

            </div>

        @endforelse

    </div>

</div>


{{-- REVIEW HISTORY --}}
<div class="card shadow-sm">

    <div class="card-header">

        <h5 class="mb-0">
            <i class="fas fa-history"></i>
            Recently Reviewed Reconciliations
        </h5>

    </div>


    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead class="table-light">

                    <tr>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Transaction Type</th>
                        <th>System Amount</th>
                        <th>Verified Amount</th>
                        <th>Variance</th>
                        <th>Status</th>
                        <th>Submitted By</th>
                        <th>Reviewed By</th>
                        <th>Review Date</th>
                        <th>Manager Notes</th>
                    </tr>

                </thead>


                <tbody>

                    @forelse($reviewedReconciliations as $reconciliation)

                        <tr>

                            <td>
                                {{ $reconciliation->reconciliation_date->format('d M Y') }}
                            </td>

                            <td>
                                {{ str_replace('_', ' ', $reconciliation->payment_method) }}
                            </td>

                            <td>
                                {{ $reconciliation->transaction_type === 'SALES'
                                    ? 'Customer Sales'
                                    : 'Supplier Payments' }}
                            </td>

                            <td>
                                {{ number_format($reconciliation->system_amount, 2) }}
                            </td>

                            <td>
                                {{ number_format($reconciliation->verified_amount, 2) }}
                            </td>

                            <td>
                                {{ number_format($reconciliation->variance, 2) }}
                            </td>

                            <td>

                                @if($reconciliation->status === 'approved')

                                    <span class="badge bg-success">Approved</span>

                                @else

                                    <span class="badge bg-danger">Rejected</span>

                                @endif

                            </td>

                            <td>
                                {{ $reconciliation->creator->name ?? '-' }}
                            </td>

                            <td>
                                {{ $reconciliation->reviewer->name ?? '-' }}
                            </td>

                            <td>
                                {{ $reconciliation->reviewed_at?->format('d M Y H:i') ?? '-' }}
                            </td>

                            <td>
                                {{ $reconciliation->manager_notes ?? '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="11" class="text-center text-muted">
                                No reviewed reconciliations found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>


</div>

{{-- SWEETALERT CONFIRMATIONS --}}
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    // APPROVAL CONFIRMATION

    document.querySelectorAll('.approve-reconciliation-form').forEach(function (form) {

        form.addEventListener('submit', function (e) {

            e.preventDefault();

            Swal.fire({
                title: 'Approve Reconciliation?',
                text: 'Are you sure you want to approve this payment reconciliation?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Approve',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {

                if (result.isConfirmed) {
                    form.submit();
                }

            });

        });

    });


    // REJECTION CONFIRMATION

    document.querySelectorAll('.reject-reconciliation-form').forEach(function (form) {

        form.addEventListener('submit', function (e) {

            e.preventDefault();

            const notes = form.querySelector('[name="manager_notes"]').value.trim();

            if (!notes) {

                Swal.fire({
                    title: 'Reason Required',
                    text: 'Please provide a reason for rejecting this reconciliation.',
                    icon: 'warning',
                    confirmButtonColor: '#dc3545'
                });

                return;
            }

            Swal.fire({
                title: 'Reject Reconciliation?',
                text: 'Are you sure you want to reject this payment reconciliation?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Reject',
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {

                if (result.isConfirmed) {
                    form.submit();
                }

            });

        });

    });

});
</script>

@endpush

@endsection
