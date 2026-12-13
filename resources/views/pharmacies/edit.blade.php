@extends('layouts.app_layout')

@section('content')

<div class="container-fluid px-3 px-md-4 py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-semibold text-dark mb-1">
                Edit Pharmacy
            </h2>
            <p class="text-muted small mb-0">
                Update pharmacy information and VAT settings.
            </p>
        </div>

        <a href="{{ route('pharmacies.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Back to Pharmacies
        </a>
    </div>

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

    <form action="{{ route('pharmacies.update', $pharmacy) }}"
          method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">

            {{-- Pharmacy Information --}}
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">

                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 fw-semibold">
                            <i class="bi bi-hospital text-primary me-2"></i>
                            Pharmacy Information
                        </h5>
                    </div>

                    <div class="card-body">

                        <div class="row g-3">

                            {{-- Pharmacy Name --}}
                            <div class="col-md-8">
                                <label for="name" class="form-label">
                                    Pharmacy Name <span class="text-danger">*</span>
                                </label>

                                <input type="text"
                                       name="name"
                                       id="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name', $pharmacy->name) }}"
                                       placeholder="Enter pharmacy name"
                                       required>

                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Pharmacy Code --}}
                            <div class="col-md-4">
                                <label for="code" class="form-label">
                                    Pharmacy Code <span class="text-danger">*</span>
                                </label>

                                <input type="text"
                                       name="code"
                                       id="code"
                                       class="form-control @error('code') is-invalid @enderror"
                                       value="{{ old('code', $pharmacy->code) }}"
                                       placeholder="e.g. PHARM-001"
                                       required>

                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <small class="text-muted">
                                    Must be unique.
                                </small>
                            </div>

                            {{-- Phone --}}
                            <div class="col-md-6">
                                <label for="phone" class="form-label">
                                    Phone Number
                                </label>

                                <input type="text"
                                       name="phone"
                                       id="phone"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       value="{{ old('phone', $pharmacy->phone) }}"
                                       placeholder="Enter phone number">

                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Email --}}
                            <div class="col-md-6">
                                <label for="email" class="form-label">
                                    Email Address
                                </label>

                                <input type="email"
                                       name="email"
                                       id="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $pharmacy->email) }}"
                                       placeholder="Enter email address">

                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Address --}}
                            <div class="col-12">
                                <label for="address" class="form-label">
                                    Address
                                </label>

                                <textarea name="address"
                                          id="address"
                                          rows="3"
                                          class="form-control @error('address') is-invalid @enderror"
                                          placeholder="Enter pharmacy address">{{ old('address', $pharmacy->address) }}</textarea>

                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Pharmacy Status --}}
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input type="hidden"
                                           name="is_active"
                                           value="0">

                                    <input class="form-check-input"
                                           type="checkbox"
                                           role="switch"
                                           id="is_active"
                                           name="is_active"
                                           value="1"
                                           {{ old('is_active', $pharmacy->is_active ? '1' : '0') == '1' ? 'checked' : '' }}>

                                    <label class="form-check-label fw-semibold"
                                           for="is_active">
                                        Active Pharmacy
                                    </label>
                                </div>

                                <small class="text-muted">
                                    Active pharmacies can be selected by authorized users.
                                </small>
                            </div>

                        </div>

                    </div>
                </div>
            </div>

            {{-- VAT Configuration --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">

                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 fw-semibold">
                            <i class="bi bi-receipt text-primary me-2"></i>
                            VAT Configuration
                        </h5>
                    </div>

                    <div class="card-body">

                        {{-- VAT Registered --}}
                        <div class="form-check form-switch mb-4">
                            <input type="hidden"
                                   name="is_vat_registered"
                                   value="0">

                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   id="is_vat_registered"
                                   name="is_vat_registered"
                                   value="1"
                                   {{ old('is_vat_registered', $pharmacy->is_vat_registered ? '1' : '0') == '1' ? 'checked' : '' }}>

                            <label class="form-check-label fw-semibold"
                                   for="is_vat_registered">
                                VAT Registered
                            </label>
                        </div>

                        {{-- VAT Details --}}
                        <div id="vatFields">

                            {{-- VAT Number --}}
                            <div class="mb-3">
                                <label for="vat_number" class="form-label">
                                    VAT Registration Number
                                </label>

                                <input type="text"
                                       name="vat_number"
                                       id="vat_number"
                                       class="form-control @error('vat_number') is-invalid @enderror"
                                       value="{{ old('vat_number', $pharmacy->vat_number) }}"
                                       placeholder="Enter VAT number">

                                @error('vat_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- VAT Rate --}}
                            <div class="mb-3">
                                <label for="vat_rate" class="form-label">
                                    VAT Rate (%) <span class="text-danger">*</span>
                                </label>

                                <input type="number"
                                       name="vat_rate"
                                       id="vat_rate"
                                       class="form-control @error('vat_rate') is-invalid @enderror"
                                       value="{{ old('vat_rate', $pharmacy->vat_rate ?? '18.00') }}"
                                       min="0"
                                       max="100"
                                       step="0.01"
                                       required>

                                @error('vat_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- VAT Effective Date --}}
                            <div class="mb-3">
                                <label for="vat_effective_from" class="form-label">
                                    VAT Effective Date
                                </label>

                                <input type="date"
                                       name="vat_effective_from"
                                       id="vat_effective_from"
                                       class="form-control @error('vat_effective_from') is-invalid @enderror"
                                       value="{{ old('vat_effective_from', $pharmacy->vat_effective_from?->format('Y-m-d')) }}">

                                @error('vat_effective_from')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <div id="vatNotRegisteredMessage"
                             class="alert alert-light border small mb-0">
                            <i class="bi bi-info-circle text-primary me-1"></i>
                            VAT is disabled for this pharmacy. You can configure it later.
                        </div>

                    </div>
                </div>
            </div>

        </div>

        {{-- Form Actions --}}
        <div class="d-flex justify-content-end gap-2 mt-4">

            <a href="{{ route('pharmacies.index') }}"
               class="btn btn-light border">
                Cancel
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i>
                Update Pharmacy
            </button>

        </div>

    </form>

</div>

{{-- VAT Toggle Script --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const vatRegistered = document.getElementById('is_vat_registered');
        const vatFields = document.getElementById('vatFields');
        const vatMessage = document.getElementById('vatNotRegisteredMessage');

        function toggleVatFields() {
            const enabled = vatRegistered.checked;

            vatFields.style.display = enabled ? 'block' : 'none';
            vatMessage.style.display = enabled ? 'none' : 'block';

            vatFields.querySelectorAll('input, select').forEach(function (field) {
                field.disabled = !enabled;
            });
        }

        vatRegistered.addEventListener('change', toggleVatFields);

        toggleVatFields();
    });
</script>

@endsection
