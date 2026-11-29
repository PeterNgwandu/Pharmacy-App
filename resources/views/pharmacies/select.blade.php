
<x-app-layout>
    <div class="container py-5">

        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">

                <div class="card shadow-sm border-0">

                    <div class="card-body p-4">

                        <div class="text-center mb-4">
                            <h4 class="fw-bold">Select Pharmacy</h4>

                            <p class="text-muted mb-0">
                                Choose the pharmacy you want to work with.
                            </p>
                        </div>

                        <form action="{{ route('pharmacies.select.store') }}"
                              method="POST">

                            @csrf

                            @foreach($pharmacies as $pharmacy)

                                <label class="border rounded p-3 mb-3 d-flex align-items-center"
                                       style="cursor: pointer;">

                                    <input
                                        type="radio"
                                        name="pharmacy_id"
                                        value="{{ $pharmacy->id }}"
                                        class="form-check-input me-3"
                                        required
                                    >

                                    <div>
                                        <div class="fw-semibold">
                                            {{ $pharmacy->name }}
                                        </div>

                                        <small class="text-muted">
                                            Code: {{ $pharmacy->code }}
                                        </small>

                                        @if($pharmacy->address)
                                            <div class="text-muted small">
                                                {{ $pharmacy->address }}
                                            </div>
                                        @endif
                                    </div>

                                </label>

                            @endforeach

                            @error('pharmacy_id')
                                <div class="text-danger small mb-3">
                                    {{ $message }}
                                </div>
                            @enderror

                            <button type="submit"
                                    class="btn btn-primary w-100">
                                Continue
                            </button>

                        </form>

                    </div>

                </div>

            </div>
        </div>

    </div>
</x-app-layout>
