@extends('layouts.app_layout')

@section('content')

<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Stock Levels</h3>
            <p class="text-muted mb-0">
                Monitor available inventory, expiry dates, and replenishment levels.
            </p>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        {{-- Total Medicines --}}
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Total Medicines</div>
                    <h3 class="fw-bold mb-0">
                        {{ number_format($summary['total_medicines']) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- In Stock --}}
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">In Stock</div>
                    <h3 class="fw-bold text-success mb-0">
                        {{ number_format($summary['in_stock']) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Low Stock --}}
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Low Stock</div>
                    <h3 class="fw-bold text-warning mb-0">
                        {{ number_format($summary['low_stock']) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Out of Stock --}}
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Out of Stock</div>
                    <h3 class="fw-bold text-danger mb-0">
                        {{ number_format($summary['out_of_stock']) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Expiring Soon --}}
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Expiring Soon</div>
                    <h3 class="fw-bold text-warning mb-0">
                        {{ number_format($summary['expiring_soon']) }}
                    </h3>
                </div>
            </div>
        </div>

        {{-- Expired --}}
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Expired Stock</div>
                    <h3 class="fw-bold text-danger mb-0">
                        {{ number_format($summary['expired']) }}
                    </h3>
                </div>
            </div>
        </div>

    </div>


    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <form method="GET" action="{{ route('stock_levels.index') }}">

                <div class="row g-3 align-items-end">

                    {{-- Search --}}
                    <div class="col-lg-4 col-md-6">
                        <label for="search" class="form-label fw-semibold">
                            Search Medicine
                        </label>

                        <input
                            type="text"
                            name="search"
                            id="search"
                            class="form-control"
                            placeholder="Medicine name, generic name, barcode..."
                            value="{{ request('search') }}"
                        >
                    </div>

                    {{-- Category --}}
                    <div class="col-lg-3 col-md-6">
                        <label for="category_id" class="form-label fw-semibold">
                            Category
                        </label>

                        <select
                            name="category_id"
                            id="category_id"
                            class="form-select"
                        >
                            <option value="">All Categories</option>

                            @foreach($categories as $category)
                                <option
                                    value="{{ $category->id }}"
                                    {{ request('category_id') == $category->id ? 'selected' : '' }}
                                >
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Stock Status --}}
                    <div class="col-lg-3 col-md-6">
                        <label for="stock_status" class="form-label fw-semibold">
                            Stock Status
                        </label>

                        <select
                            name="stock_status"
                            id="stock_status"
                            class="form-select"
                        >
                            <option value="">All Stock Statuses</option>

                            <option value="In Stock"
                                {{ request('stock_status') === 'In Stock' ? 'selected' : '' }}>
                                In Stock
                            </option>

                            <option value="Low Stock"
                                {{ request('stock_status') === 'Low Stock' ? 'selected' : '' }}>
                                Low Stock
                            </option>

                            <option value="Out of Stock"
                                {{ request('stock_status') === 'Out of Stock' ? 'selected' : '' }}>
                                Out of Stock
                            </option>
                        </select>
                    </div>

                    {{-- Buttons --}}
                    <div class="col-lg-2 col-md-6">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-1"></i>
                                Filter
                            </button>

                            <a
                                href="{{ route('stock_levels.index') }}"
                                class="btn btn-outline-secondary"
                                title="Reset filters"
                            >
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </div>

                </div>

            </form>

        </div>
    </div>


    {{-- Stock Levels Table --}}
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white border-0 py-3">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Inventory Overview</h5>

                <span class="text-muted small">
                    {{ $medicines->count() }} medicines
                </span>
            </div>
        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Medicine</th>
                            <th>Category</th>
                            <th>Pack Information</th>
                            <th>Available Stock</th>
                            <th>Reorder Level</th>
                            <th>Expiring Soon</th>
                            <th>Expired Stock</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($medicines as $medicine)

                            <tr>

                                {{-- Number --}}
                                <td class="ps-3">
                                    {{ $loop->iteration }}
                                </td>

                                {{-- Medicine --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ $medicine->name }}
                                    </div>

                                    <div class="text-muted small">
                                        {{ $medicine->generic_name }}
                                    </div>

                                    @if($medicine->strength)
                                        <div class="text-muted small">
                                            {{ $medicine->strength }}
                                        </div>
                                    @endif

                                    @if($medicine->barcode)
                                        <div class="text-muted small">
                                            Barcode: {{ $medicine->barcode }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Category --}}
                                <td>
                                    {{ $medicine->category->name ?? 'N/A' }}
                                </td>

                                {{-- Pack Information --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ number_format($medicine->units_per_pack) }}
                                        {{ $medicine->base_unit }}
                                    </div>

                                    <div class="text-muted small">
                                        per {{ $medicine->pack_unit }}
                                    </div>
                                </td>

                                {{-- Available Stock --}}
                                <td>
                                    <div class="fw-bold">
                                        {{ number_format($medicine->usable_stock_packs, 2) }}
                                        {{ $medicine->pack_unit }}
                                    </div>

                                    <div class="text-muted small">
                                        {{ number_format($medicine->usable_stock_base_units, 2) }}
                                        {{ $medicine->base_unit }}
                                    </div>
                                </td>

                                {{-- Reorder Level --}}
                                <td>
                                    <div class="fw-semibold">
                                        {{ number_format($medicine->reorder_level) }}
                                        {{ $medicine->pack_unit }}
                                    </div>
                                </td>

                                {{-- Expiring Soon --}}
                                <td>
                                    @if($medicine->expiring_soon_base_units > 0)
                                        <span class="text-warning fw-semibold">
                                            {{ number_format($medicine->expiring_soon_packs, 2) }}
                                            {{ $medicine->pack_unit }}
                                        </span>

                                        <div class="text-muted small">
                                            {{ number_format($medicine->expiring_soon_base_units, 2) }}
                                            {{ $medicine->base_unit }}
                                        </div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                {{-- Expired Stock --}}
                                <td>
                                    @if($medicine->expired_stock_base_units > 0)
                                        <span class="text-danger fw-semibold">
                                            {{ number_format($medicine->expired_stock_packs, 2) }}
                                            {{ $medicine->pack_unit }}
                                        </span>

                                        <div class="text-muted small">
                                            {{ number_format($medicine->expired_stock_base_units, 2) }}
                                            {{ $medicine->base_unit }}
                                        </div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                {{-- Status --}}
                                <td>
                                    @if($medicine->stock_status === 'In Stock')
                                        <span class="badge bg-success">
                                            In Stock
                                        </span>

                                    @elseif($medicine->stock_status === 'Low Stock')
                                        <span class="badge bg-warning text-dark">
                                            Low Stock
                                        </span>

                                    @else
                                        <span class="badge bg-danger">
                                            Out of Stock
                                        </span>
                                    @endif
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="text-center py-5">

                                    <i class="bi bi-box-seam fs-1 text-muted"></i>

                                    <h6 class="mt-3 fw-semibold">
                                        No medicines found
                                    </h6>

                                    <p class="text-muted mb-0">
                                        There are no medicines matching your filters.
                                    </p>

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
