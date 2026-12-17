@extends('layouts.app_layout')

@section('content')

<div class="container-fluid px-3 px-md-4 py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-semibold text-dark mb-1">
                Pharmacy User Assignment
            </h2>

            <p class="text-muted small mb-0">
                Manage users assigned to {{ $pharmacy->name }}.
            </p>
        </div>

        <a href="{{ route('pharmacies.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Back to Pharmacies
        </a>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Please correct the following errors:</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Pharmacy Summary --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row align-items-center">

                <div class="col-md-8">
                    <div class="d-flex align-items-center">
                        <div class="rounded bg-light p-3 me-3">
                            <i class="bi bi-hospital fs-3 text-primary"></i>
                        </div>

                        <div>
                            <h5 class="fw-semibold mb-1">
                                {{ $pharmacy->name }}
                            </h5>

                            <div class="text-muted small">
                                Pharmacy Code: {{ $pharmacy->code }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <span class="badge {{ $pharmacy->is_active ? 'bg-success' : 'bg-danger' }}">
                        {{ $pharmacy->is_active ? 'Active Pharmacy' : 'Inactive Pharmacy' }}
                    </span>
                </div>

            </div>
        </div>
    </div>

    <div class="row g-4">

        {{-- Assign User --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-semibold">
                        <i class="bi bi-person-plus text-primary me-2"></i>
                        Assign User
                    </h5>
                </div>

                <div class="card-body">

                    @if ($availableUsers->isNotEmpty())

                        <form action="{{ route('pharmacies.users.store', $pharmacy) }}"
                              method="POST">
                            @csrf

                            <div class="mb-3">
                                <label for="user_id" class="form-label">
                                    Select User <span class="text-danger">*</span>
                                </label>

                                <select name="user_id"
                                        id="user_id"
                                        class="form-select @error('user_id') is-invalid @enderror"
                                        required>

                                    <option value="">Choose a user</option>

                                    @foreach ($availableUsers as $user)
                                        <option value="{{ $user->id }}"
                                            {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }} ({{ $user->email }})
                                        </option>
                                    @endforeach

                                </select>

                                @error('user_id')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-person-check me-1"></i>
                                Assign User
                            </button>
                        </form>

                    @else

                        <div class="alert alert-light border mb-0">
                            <i class="bi bi-info-circle text-primary me-1"></i>
                            All existing users are already assigned to this pharmacy.
                        </div>

                    @endif

                    <hr>

                    <small class="text-muted">
                        Assigning a user grants them access to this pharmacy,
                        subject to their account and role permissions.
                    </small>

                </div>
            </div>
        </div>

        {{-- Assigned Users --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">
                        <i class="bi bi-people text-primary me-2"></i>
                        Assigned Users
                    </h5>

                    <span class="badge bg-light text-dark border">
                        {{ $assignedUsers->total() }} Users
                    </span>
                </div>

                <div class="card-body p-0">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">User</th>
                                    <th>Role</th>
                                    <th>Access Status</th>
                                    <th class="text-end pe-3">Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse ($assignedUsers as $assignedUser)

                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-semibold">
                                                {{ $assignedUser->name }}
                                            </div>

                                            <small class="text-muted">
                                                {{ $assignedUser->email }}
                                            </small>
                                        </td>

                                        <td>
                                            @forelse ($assignedUser->getRoleNames() as $role)
                                                <span class="badge bg-light text-dark border me-1">
                                                    {{ ucfirst($role) }}
                                                </span>
                                            @empty
                                                <span class="text-muted small">
                                                    No role assigned
                                                </span>
                                            @endforelse
                                        </td>

                                        <td>
                                            @if ($assignedUser->pivot->is_active)
                                                <span class="badge bg-success">
                                                    Active
                                                </span>
                                            @else
                                                <span class="badge bg-danger">
                                                    Inactive
                                                </span>
                                            @endif
                                        </td>

                                        <td class="text-end pe-3">
                                            <div class="d-inline-flex gap-1">

                                                {{-- Toggle Access --}}
                                                <form action="{{ route('pharmacies.users.toggle-status', [$pharmacy, $assignedUser]) }}"
                                                      method="POST">
                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit"
                                                            class="btn btn-sm {{ $assignedUser->pivot->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                                            title="{{ $assignedUser->pivot->is_active ? 'Deactivate access' : 'Activate access' }}">

                                                        <i class="bi {{ $assignedUser->pivot->is_active ? 'bi-person-lock' : 'bi-person-check' }}"></i>
                                                    </button>
                                                </form>

                                                {{-- Remove Assignment --}}
                                                <form action="{{ route('pharmacies.users.destroy', [$pharmacy, $assignedUser]) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Are you sure you want to remove this user from this pharmacy?');">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Remove user">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>

                                            </div>
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <i class="bi bi-people fs-2 text-muted"></i>

                                            <p class="text-muted mb-0 mt-2">
                                                No users have been assigned to this pharmacy yet.
                                            </p>
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>
                        </table>
                    </div>

                </div>

                @if ($assignedUsers->hasPages())
                    <div class="card-footer bg-white">
                        {{ $assignedUsers->links() }}
                    </div>
                @endif

            </div>
        </div>

    </div>

</div>

@endsection
