
<x-app-layout>

    {{-- ========================================================= --}}
    {{-- HEADER --}}
    {{-- ========================================================= --}}

    <x-slot name="header">
        <div class="stock-alert-header">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                <div>
                    <h2 class="stock-alert-title mb-1">
                        <i class="bi bi-clipboard2-pulse text-primary me-2"></i>
                        Stock Alerts Dashboard
                    </h2>

                    <p class="text-muted small mb-0">
                        Monitor stock availability, expiry dates and inventory risks.
                    </p>
                </div>

                <a href="{{ route('stock_levels.index') }}"
                   class="btn btn-primary">
                    <i class="bi bi-box-seam me-2"></i>
                    View Stock Levels
                </a>

            </div>

        </div>
    </x-slot>


    {{-- ========================================================= --}}
    {{-- DASHBOARD --}}
    {{-- ========================================================= --}}

    <div class="stock-alert-dashboard">

        {{-- SUMMARY CARDS --}}
        <div class="row g-3 mb-4">

            {{-- LOW STOCK --}}
            <div class="col-12 col-sm-6 col-xl-3">

                <div class="alert-kpi-card">

                    <div class="alert-kpi-content">

                        <span class="alert-kpi-label">
                            Low Stock Medicines
                        </span>

                        <h3 class="alert-kpi-value text-warning">
                            {{ $summary['low_stock_count'] }}
                        </h3>

                        <a href="#low-stock" class="alert-kpi-link">
                            View details <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>

                    <div class="alert-kpi-icon bg-warning-subtle text-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>

                </div>

            </div>


            {{-- OUT OF STOCK --}}
            <div class="col-12 col-sm-6 col-xl-3">

                <div class="alert-kpi-card">

                    <div class="alert-kpi-content">

                        <span class="alert-kpi-label">
                            Out of Stock
                        </span>

                        <h3 class="alert-kpi-value text-danger">
                            {{ $summary['out_of_stock_count'] }}
                        </h3>

                        <a href="#out-of-stock" class="alert-kpi-link">
                            View details <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>

                    <div class="alert-kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-x-circle"></i>
                    </div>

                </div>

            </div>


            {{-- EXPIRING SOON --}}
            <div class="col-12 col-sm-6 col-xl-3">

                <div class="alert-kpi-card">

                    <div class="alert-kpi-content">

                        <span class="alert-kpi-label">
                            Expiring Within 30 Days
                        </span>

                        <h3 class="alert-kpi-value text-info">
                            {{ $summary['expiring_soon_count'] }}
                        </h3>

                        <a href="#expiring-soon" class="alert-kpi-link">
                            View details <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>

                    <div class="alert-kpi-icon bg-info-subtle text-info">
                        <i class="bi bi-calendar-event"></i>
                    </div>

                </div>

            </div>


            {{-- EXPIRED --}}
            <div class="col-12 col-sm-6 col-xl-3">

                <div class="alert-kpi-card">

                    <div class="alert-kpi-content">

                        <span class="alert-kpi-label">
                            Expired Medicines
                        </span>

                        <h3 class="alert-kpi-value text-danger">
                            {{ $summary['expired_count'] }}
                        </h3>

                        <a href="#expired" class="alert-kpi-link">
                            View details <i class="bi bi-arrow-right"></i>
                        </a>

                    </div>

                    <div class="alert-kpi-icon bg-danger-subtle text-danger">
                        <i class="bi bi-calendar-x"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- ===================================================== --}}
        {{-- LOW STOCK MEDICINES --}}
        {{-- ===================================================== --}}

        <div class="alert-section-card mb-4" id="low-stock">

            <div class="alert-section-header">

                <div class="d-flex align-items-center gap-2">

                    <div class="section-icon text-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>

                    <div>
                        <h5 class="mb-0">Low Stock Medicines</h5>
                        <small class="text-muted">
                            Medicines approaching their reorder level
                        </small>
                    </div>

                </div>

                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                    {{ $lowStockMedicines->count() }} Medicines
                </span>

            </div>

            <div class="alert-section-body">

                @if($lowStockMedicines->isEmpty())

                    <div class="alert-empty-state">

                        <i class="bi bi-check-circle text-success"></i>

                        <h6>No Low Stock Medicines</h6>

                        <p class="mb-0">
                            All medicines are currently above their reorder levels.
                        </p>

                    </div>

                @else

                    <div class="table-responsive">

                        <table class="table alert-table align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Generic Name</th>
                                    <th>Available Stock (Packs)</th>
                                    <th>Reorder Level (Packs)</th>
                                    <th>Shortage (Packs)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($lowStockMedicines as $medicine)

                                    <tr>

                                        <td class="fw-semibold">
                                            {{ $medicine->name }}
                                        </td>

                                        <td>
                                            {{ $medicine->generic_name ?? '-' }}
                                        </td>

                                        <td>
                                            {{ number_format($medicine->usable_stock_packs, 2) }}
                                        </td>

                                        <td>
                                            {{ number_format($medicine->reorder_level, 2) }}
                                        </td>

                                        <td class="fw-semibold text-warning">
                                            {{ number_format(
                                                max(
                                                    $medicine->reorder_level - $medicine->usable_stock_packs,
                                                    0
                                                ),
                                                2
                                            ) }}
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                                                Low Stock
                                            </span>
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

            </div>

        </div>


        {{-- ===================================================== --}}
        {{-- OUT OF STOCK MEDICINES --}}
        {{-- ===================================================== --}}

        <div class="alert-section-card mb-4" id="out-of-stock">

            <div class="alert-section-header">

                <div class="d-flex align-items-center gap-2">

                    <div class="section-icon text-danger">
                        <i class="bi bi-x-circle"></i>
                    </div>

                    <div>
                        <h5 class="mb-0">Out of Stock Medicines</h5>
                        <small class="text-muted">
                            Medicines with no usable stock available
                        </small>
                    </div>

                </div>

                <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">
                    {{ $outOfStockMedicines->count() }} Medicines
                </span>

            </div>

            <div class="alert-section-body">

                @if($outOfStockMedicines->isEmpty())

                    <div class="alert-empty-state">

                        <i class="bi bi-check-circle text-success"></i>

                        <h6>No Out of Stock Medicines</h6>

                        <p class="mb-0">
                            All medicines have usable stock available.
                        </p>

                    </div>

                @else

                    <div class="table-responsive">

                        <table class="table alert-table align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Generic Name</th>
                                    <th>Reorder Level (Packs)</th>
                                    <th>Available Stock (Packs)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($outOfStockMedicines as $medicine)

                                    <tr>

                                        <td class="fw-semibold">
                                            {{ $medicine->name }}
                                        </td>

                                        <td>
                                            {{ $medicine->generic_name ?? '-' }}
                                        </td>

                                        <td>
                                            {{ number_format($medicine->reorder_level, 2) }}
                                        </td>

                                        <td class="fw-semibold text-danger">
                                            {{ number_format($medicine->usable_stock_packs ?? 0, 2) }}
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">
                                                Out of Stock
                                            </span>
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

            </div>

        </div>


        {{-- ===================================================== --}}
        {{-- EXPIRING SOON BATCHES --}}
        {{-- ===================================================== --}}

        <div class="alert-section-card mb-4" id="expiring-soon">

            <div class="alert-section-header">

                <div class="d-flex align-items-center gap-2">

                    <div class="section-icon text-info">
                        <i class="bi bi-calendar-event"></i>
                    </div>

                    <div>
                        <h5 class="mb-0">Expiring Soon Batches</h5>
                        <small class="text-muted">
                            Active batches expiring within the next 30 days
                        </small>
                    </div>

                </div>

                <span class="badge rounded-pill bg-info-subtle text-info-emphasis">
                    {{ $expiringSoonBatches->count() }} Batches
                </span>

            </div>

            <div class="alert-section-body">

                @if($expiringSoonBatches->isEmpty())

                    <div class="alert-empty-state">

                        <i class="bi bi-calendar-check text-success"></i>

                        <h6>No Expiring Batches</h6>

                        <p class="mb-0">
                            No active batches are expiring within the next 30 days.
                        </p>

                    </div>

                @else

                    <div class="table-responsive">

                        <table class="table alert-table align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Batch Number</th>
                                    <th>Available Quantity (Base Units)</th>
                                    <th>Expiry Date</th>
                                    <th>Days Remaining</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($expiringSoonBatches as $batch)

                                    @php
                                        $daysRemaining = now()
                                            ->startOfDay()
                                            ->diffInDays(
                                                $batch->expires_at->startOfDay(),
                                                false
                                            );
                                    @endphp

                                    <tr>

                                        <td class="fw-semibold">
                                            {{ $batch->medicine->name ?? '-' }}
                                        </td>

                                        <td>
                                            {{ $batch->batch_number }}
                                        </td>

                                        <td>
                                            {{ number_format($batch->quantity, 2) }}
                                        </td>

                                        <td>
                                            {{ $batch->expires_at->format('d M Y') }}
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis">
                                                {{ $daysRemaining }} Days
                                            </span>
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

            </div>

        </div>


        {{-- ===================================================== --}}
        {{-- EXPIRED BATCHES --}}
        {{-- ===================================================== --}}

        <div class="alert-section-card mb-4" id="expired">

            <div class="alert-section-header">

                <div class="d-flex align-items-center gap-2">

                    <div class="section-icon text-danger">
                        <i class="bi bi-calendar-x"></i>
                    </div>

                    <div>
                        <h5 class="mb-0">Expired Batches</h5>
                        <small class="text-muted">
                            Active batches that have passed their expiry date
                        </small>
                    </div>

                </div>

                <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">
                    {{ $expiredBatches->count() }} Batches
                </span>

            </div>

            <div class="alert-section-body">

                @if($expiredBatches->isEmpty())

                    <div class="alert-empty-state">

                        <i class="bi bi-check-circle text-success"></i>

                        <h6>No Expired Batches</h6>

                        <p class="mb-0">
                            No active expired batches with remaining quantity were found.
                        </p>

                    </div>

                @else

                    <div class="table-responsive">

                        <table class="table alert-table align-middle mb-0">

                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Batch Number</th>
                                    <th>Available Quantity (Base Units)</th>
                                    <th>Expiry Date</th>
                                    <th>Days Expired</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($expiredBatches as $batch)

                                    @php
                                        $daysExpired = $batch->expires_at
                                            ->startOfDay()
                                            ->diffInDays(
                                                now()->startOfDay(),
                                                false
                                            );
                                    @endphp

                                    <tr class="expired-row">

                                        <td class="fw-semibold">
                                            {{ $batch->medicine->name ?? '-' }}
                                        </td>

                                        <td>
                                            {{ $batch->batch_number }}
                                        </td>

                                        <td>
                                            {{ number_format($batch->quantity, 2) }}
                                        </td>

                                        <td class="text-danger fw-semibold">
                                            {{ $batch->expires_at->format('d M Y') }}
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">
                                                {{ $daysExpired }} Days
                                            </span>
                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

            </div>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- DASHBOARD STYLES --}}
    {{-- ========================================================= --}}

    <style>
        .stock-alert-header {
            width: 100%;
            padding: 18px 24px;
            background: #ffffff;
        }

        .stock-alert-title {
            font-size: 1.35rem;
            font-weight: 600;
            color: #1f2937;
        }

        .stock-alert-dashboard {
            width: 100%;
            padding: 24px;
            background: #f4f6f9;
            min-height: calc(100vh - 140px);
        }

        .alert-kpi-card {
            background: #ffffff;
            border: 1px solid #e9edf2;
            border-radius: 10px;
            padding: 22px;
            min-height: 155px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            box-shadow: 0 2px 5px rgba(15, 23, 42, 0.03);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .alert-kpi-card:hover {
            box-shadow: 0 5px 15px rgba(15, 23, 42, 0.07);
            transform: translateY(-2px);
        }

        .alert-kpi-content {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .alert-kpi-label {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .alert-kpi-value {
            font-size: 2rem;
            font-weight: 700;
            margin-top: 8px;
            margin-bottom: 12px;
        }

        .alert-kpi-link {
            margin-top: auto;
            font-size: 0.8rem;
            text-decoration: none;
            color: #2563eb;
        }

        .alert-kpi-link:hover {
            color: #1d4ed8;
        }

        .alert-kpi-icon {
            width: 54px;
            height: 54px;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .alert-section-card {
            background: #ffffff;
            border: 1px solid #e9edf2;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(15, 23, 42, 0.03);
        }

        .alert-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 18px 22px;
            border-bottom: 1px solid #edf0f4;
            background: #ffffff;
        }

        .alert-section-header h5 {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
        }

        .section-icon {
            font-size: 1.25rem;
            width: 32px;
            text-align: center;
        }

        .alert-section-body {
            background: #ffffff;
        }

        .alert-table {
            font-size: 0.875rem;
        }

        .alert-table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            padding: 13px 18px;
            white-space: nowrap;
            border-bottom: 1px solid #e9edf2;
        }

        .alert-table tbody td {
            padding: 13px 18px;
            color: #334155;
            border-bottom: 1px solid #f0f2f5;
        }

        .alert-table tbody tr:last-child td {
            border-bottom: none;
        }

        .alert-table tbody tr:hover {
            background: #f8fafc;
        }

        .expired-row {
            background: #fffafa;
        }

        .alert-empty-state {
            text-align: center;
            padding: 42px 20px;
        }

        .alert-empty-state > i {
            font-size: 2rem;
            margin-bottom: 12px;
            display: inline-block;
        }

        .alert-empty-state h6 {
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .alert-empty-state p {
            color: #64748b;
            font-size: 0.875rem;
        }

        @media (max-width: 767px) {
            .stock-alert-header {
                padding: 16px;
            }

            .stock-alert-dashboard {
                padding: 16px;
            }

            .alert-section-header {
                padding: 15px;
            }

            .alert-table thead th,
            .alert-table tbody td {
                padding: 12px;
            }
        }
    </style>

</x-app-layout>
