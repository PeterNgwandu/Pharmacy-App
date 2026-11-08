@extends('layouts.app_layout')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h4 class="mb-1">Cash Closing Review</h4>
            <p class="text-muted mb-0">
                Review and approve daily cash closings.
            </p>
        </div>

        <a href="{{ route('accounting.reconciliation') }}"
            class="btn btn-secondary">

            <i class="fas fa-arrow-left"></i>
            Back to Reconciliation

        </a>

    </div>


    {{-- Success Message --}}
    @if(session('success'))

        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}

            <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>
        </div>

    @endif


    {{-- Validation Errors --}}
    @if($errors->any())

        <div class="alert alert-danger">

            <strong>Please check the following:</strong>

            <ul class="mb-0 mt-2">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- Pending Closings --}}
    <div class="card shadow-sm mb-4">

        <div class="card-header bg-warning">

            <h5 class="mb-0">
                <i class="fas fa-clock"></i>
                Pending Cash Closings

                <span class="badge bg-dark">
                    {{ $pendingClosings->count() }}
                </span>
            </h5>

        </div>


        <div class="card-body">

            @forelse($pendingClosings as $closing)

                <div class="border rounded p-3 mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h5 class="mb-0">
                            Closing Date:
                            {{ $closing->closing_date->format('d M Y') }}
                        </h5>

                        <span class="badge bg-warning text-dark">
                            Awaiting Approval
                        </span>

                    </div>


                    <div class="row">

                        <div class="col-md-3 mb-3">

                            <small class="text-muted">
                                Opening Cash
                            </small>

                            <h5>
                                {{ number_format($closing->opening_cash, 2) }}
                            </h5>

                        </div>


                        <div class="col-md-3 mb-3">

                            <small class="text-muted">
                                Cash Sales
                            </small>

                            <h5 class="text-success">
                                {{ number_format($closing->cash_sales, 2) }}
                            </h5>

                        </div>


                        <div class="col-md-3 mb-3">

                            <small class="text-muted">
                                Cash Supplier Payments
                            </small>

                            <h5 class="text-danger">
                                {{ number_format($closing->cash_payments, 2) }}
                            </h5>

                        </div>


                        <div class="col-md-3 mb-3">

                            <small class="text-muted">
                                Expected Cash
                            </small>

                            <h5>
                                {{ number_format($closing->expected_cash, 2) }}
                            </h5>

                        </div>


                        <div class="col-md-3 mb-3">

                            <small class="text-muted">
                                Actual Cash
                            </small>

                            <h5>
                                {{ number_format($closing->actual_cash, 2) }}
                            </h5>

                        </div>


                        <div class="col-md-3 mb-3">

                            <small class="text-muted">
                                Variance
                            </small>

                            <h5 class="
                                @if($closing->variance < 0)
                                    text-danger
                                @elseif($closing->variance > 0)
                                    text-success
                                @else
                                    text-primary
                                @endif
                            ">

                                {{ number_format($closing->variance, 2) }}

                                <small>
                                    ({{ $closing->variance_type }})
                                </small>

                            </h5>

                        </div>


                        <div class="col-md-6 mb-3">

                            <small class="text-muted">
                                Submitted By
                            </small>

                            <h6>
                                {{ $closing->creator->name ?? 'Unknown' }}
                            </h6>

                            <small class="text-muted">
                                Submitted:
                                {{ $closing->submitted_at?->format('d M Y H:i') ?? '-' }}
                            </small>

                        </div>

                    </div>


                    <hr>


                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Cashier's Variance Explanation
                        </label>

                        <div class="bg-light rounded p-3">

                            {{ $closing->variance_explanation ?: 'No explanation provided.' }}

                        </div>

                    </div>


                    {{-- Manager Actions --}}
                    <div class="row">

                        {{-- Approve --}}
                        <div class="col-md-6">

                            <form
                                action="{{ route('accounting.cash_closing.approve', $closing->id) }}"
                                method="POST">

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
                                    class="btn btn-success w-100"
                                    onclick="return confirm('Are you sure you want to approve this cash closing?')">

                                    <i class="fas fa-check-circle"></i>
                                    Approve Closing

                                </button>

                            </form>

                        </div>


                        {{-- Reject --}}
                        <div class="col-md-6">

                            <form
                                action="{{ route('accounting.cash_closing.reject', $closing->id) }}"
                                method="POST">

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
                                        placeholder="Explain why this closing is being rejected..."></textarea>

                                </div>

                                <button type="submit"
                                    class="btn btn-danger w-100"
                                    onclick="return confirm('Are you sure you want to reject this cash closing?')">

                                    <i class="fas fa-times-circle"></i>
                                    Reject Closing

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            @empty

                <div class="text-center py-5">

                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>

                    <h5>No Pending Cash Closings</h5>

                    <p class="text-muted mb-0">
                        There are currently no cash closings awaiting approval.
                    </p>

                </div>

            @endforelse

        </div>

    </div>


    {{-- Recently Reviewed Closings --}}
    <div class="card shadow-sm">

        <div class="card-header">

            <h5 class="mb-0">
                <i class="fas fa-history"></i>
                Recently Reviewed Closings
            </h5>

        </div>


        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-light">

                        <tr>
                            <th>Date</th>
                            <th>Submitted By</th>
                            <th>Expected Cash</th>
                            <th>Actual Cash</th>
                            <th>Variance</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Review Date</th>
                            <th>Manager Notes</th>
                        </tr>

                    </thead>


                    <tbody>

                        @forelse($reviewedClosings as $closing)

                            <tr>

                                <td>
                                    {{ $closing->closing_date->format('d M Y') }}
                                </td>

                                <td>
                                    {{ $closing->creator->name ?? '-' }}
                                </td>

                                <td>
                                    {{ number_format($closing->expected_cash, 2) }}
                                </td>

                                <td>
                                    {{ number_format($closing->actual_cash, 2) }}
                                </td>

                                <td>
                                    {{ number_format($closing->variance, 2) }}
                                </td>

                                <td>

                                    @if($closing->status === 'approved')

                                        <span class="badge bg-success">
                                            Approved
                                        </span>

                                    @else

                                        <span class="badge bg-danger">
                                            Rejected
                                        </span>

                                    @endif

                                </td>

                                <td>
                                    {{ $closing->reviewer->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $closing->reviewed_at?->format('d M Y H:i') ?? '-' }}
                                </td>

                                <td>
                                    {{ $closing->manager_notes ?? '-' }}
                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="9" class="text-center text-muted">
                                    No reviewed closings found.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

@push('scripts')
<script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    document.addEventListener('DOMContentLoaded', function () {

        // APPROVE CONFIRMATION
        document.querySelectorAll('.approve-closing-form').forEach(function (form) {

            form.addEventListener('submit', function (e) {

                e.preventDefault();

                Swal.fire({
                    title: 'Approve Cash Closing?',
                    text: 'Are you sure you want to approve this daily cash closing?',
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


        // REJECT CONFIRMATION
        document.querySelectorAll('.reject-closing-form').forEach(function (form) {

            form.addEventListener('submit', function (e) {

                e.preventDefault();

                const managerNotes = form.querySelector('[name="manager_notes"]').value.trim();

                if (!managerNotes) {

                    Swal.fire({
                        title: 'Reason Required',
                        text: 'Please provide a reason for rejecting this cash closing.',
                        icon: 'warning',
                        confirmButtonColor: '#dc3545'
                    });

                    return;
                }

                Swal.fire({
                    title: 'Reject Cash Closing?',
                    text: 'Are you sure you want to reject this daily cash closing?',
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