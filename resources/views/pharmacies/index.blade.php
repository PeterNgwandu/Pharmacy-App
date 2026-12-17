@extends('layouts.app_layout')

@section('content')

<div class="container-fluid px-3 px-md-4 py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-semibold text-dark mb-1">
                Pharmacy Management
            </h2>

            <p class="text-muted small mb-0">
                Manage pharmacies, their status, and VAT registration.
            </p>
        </div>

        <a href="{{ route('pharmacies.create') }}"
           class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Add Pharmacy
        </a>

    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Total Pharmacies</p>
                    <h3 class="fw-bold mb-0">
                        {{ $pharmacies->total() }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">Active Pharmacies</p>
                    <h3 class="fw-bold mb-0">
                        {{ \App\Models\Pharmacy::where('is_active', true)->count() }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted small mb-1">VAT Registered</p>
                    <h3 class="fw-bold mb-0">
                        {{ \App\Models\Pharmacy::where('is_vat_registered', true)->count() }}
                    </h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Pharmacies Table --}}
    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-semibold">Registered Pharmacies</h5>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Pharmacy</th>
                            <th>Code</th>
                            <th>Contact</th>
                            <th>Users</th>
                            <th>VAT Status</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($pharmacies as $pharmacy)
                            <tr>
                                <td class="ps-3">
                                    {{ $pharmacies->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        {{ $pharmacy->name }}
                                    </div>

                                    <div class="text-muted small">
                                        {{ $pharmacy->address ?? 'No address provided' }}
                                    </div>
                                </td>

                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $pharmacy->code }}
                                    </span>
                                </td>

                                <td>
                                    <div>{{ $pharmacy->phone ?? 'N/A' }}</div>
                                    <div class="text-muted small">
                                        {{ $pharmacy->email ?? '' }}
                                    </div>
                                </td>

                                <td>
                                    <span class="badge bg-secondary">
                                        {{ $pharmacy->users_count }}
                                    </span>
                                </td>

                                <td>
                                    @if ($pharmacy->is_vat_registered)
                                        <span class="badge bg-success">
                                            VAT Registered
                                        </span>

                                        <div class="text-muted small mt-1">
                                            {{ $pharmacy->vat_number }}
                                        </div>
                                    @else
                                        <span class="badge bg-secondary">
                                            Not Registered
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if ($pharmacy->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>

                                <td class="text-end pe-3">
                                    <div class="d-inline-flex gap-2">

                                        <a href="{{ route('pharmacies.edit', $pharmacy) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Edit Pharmacy">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form action="{{ route('pharmacies.toggle-status', $pharmacy) }}"
                                              method="POST"
                                              onsubmit="return confirm('Are you sure you want to change this pharmacy status?');">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="btn btn-sm {{ $pharmacy->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                <i class="bi {{ $pharmacy->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                            </button>
                                        </form>

                                        <a href="{{ route('pharmacies.users.index', $pharmacy) }}"
                                            class="btn btn-sm btn-outline-success"
                                            title="Manage Pharmacy Users"> Manage Users
                                            <i class="bi bi-people"></i>
                                        </a>

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="8"
                                    class="text-center py-5 text-muted">
                                    No pharmacies registered yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>

            </div>
        </div>

        @if ($pharmacies->hasPages())
            <div class="card-footer bg-white">
                {{ $pharmacies->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
