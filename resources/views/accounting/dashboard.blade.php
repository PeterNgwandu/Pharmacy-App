{{-- DASHBOARD FILTERS --}}

<div class="card shadow-sm mb-4">

    <div class="card-header bg-white">

        <h5 class="mb-0">
            <i class="fas fa-filter"></i>
            Dashboard Filters
        </h5>

    </div>

    <div class="card-body">

        <div class="row">

            {{-- MONTH FILTER --}}

            <div class="col-md-5 mb-3">

                <form method="GET"
                      action="{{ route('accounting.dashboard') }}">

                    <label class="form-label fw-bold">
                        Filter by Month
                    </label>

                    <div class="input-group">

                        <input type="month"
                               name="month"
                               class="form-control"
                               value="{{ $selectedMonth ?? now()->format('Y-m') }}"
                               required>

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="fas fa-search"></i>
                            Apply

                        </button>

                    </div>

                </form>

            </div>


            {{-- DATE RANGE FILTER --}}

            <div class="col-md-7 mb-3">

                <form method="GET"
                      action="{{ route('accounting.dashboard') }}">

                    <label class="form-label fw-bold">
                        Filter by Date Range
                    </label>

                    <div class="row">

                        <div class="col-md-4 mb-2">

                            <input type="date"
                                   name="from_date"
                                   class="form-control"
                                   value="{{ $fromDate }}"
                                   required>

                        </div>

                        <div class="col-md-4 mb-2">

                            <input type="date"
                                   name="to_date"
                                   class="form-control"
                                   value="{{ $toDate }}"
                                   required>

                        </div>

                        <div class="col-md-4 mb-2">

                            <button type="submit"
                                    class="btn btn-success w-100">

                                <i class="fas fa-filter"></i>
                                Apply

                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>


        {{-- SELECTED PERIOD --}}

        <div class="mt-2">

            <span class="text-muted">
                Currently displaying:
            </span>

            <strong>
                {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}
                -
                {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
            </strong>

            <a href="{{ route('accounting.dashboard') }}"
               class="btn btn-sm btn-outline-secondary ms-2">

                <i class="fas fa-redo"></i>
                Reset

            </a>

        </div>

    </div>

</div>