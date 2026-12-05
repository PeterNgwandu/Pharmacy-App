@php
    $availablePharmacies = Auth::user()
        ? Auth::user()->pharmacies()
            ->where('pharmacies.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('pharmacies.name')
            ->get()
        : collect();

    $activePharmacyId = session('active_pharmacy_id');
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex justify-between h-16">

            <!-- Navigation Links -->
            <div class="flex items-center">

                <div class="hidden sm:flex sm:items-center sm:ml-6">

                    <!-- Manage Users -->
                    <div class="sm:flex sm:items-center sm:ms-6 dropdown-center">
                        <button class="btn btn-secondary dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            Manage Users
                        </button>

                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('users.index') }}">View Users</a></li>
                            <li><a class="dropdown-item" href="{{ route('users.create') }}">Create Users</a></li>
                        </ul>
                    </div>

                    <!-- Medicine Master & Inventory -->
                    <div class="sm:flex sm:items-center sm:ms-6 dropdown-center">
                        <button class="btn btn-secondary dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown">
                            Medicine Master & Inventory
                        </button>

                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('medicines.index') }}">Medicine Master</a></li>
                            <li><a class="dropdown-item" href="{{ route('categories.index') }}">Manage Category & Dosage Form</a></li>
                            <li><a class="dropdown-item" href="{{ route('medicines_batch.index') }}">Medicines Batch Listings</a></li>
                            <li><a class="dropdown-item" href="{{ route('medicines.create') }}">Create Medicine</a></li>
                            <li><a class="dropdown-item" href="{{ route('medicines_batch.create') }}">Receive Medicine</a></li>
                            <li><a class="dropdown-item" href="{{ route('stock_levels.index') }}">Stock Levels</a></li>
                            <li><a class="dropdown-item" href="{{ route('stock_movement.adjustment') }}">Stock Adjustments</a></li>
                            <li><a class="dropdown-item" href="{{ route('stock_movement.listings') }}">Stock Movement Listings</a></li>
                            <li><a class="dropdown-item" href="{{ route('medicine_batches.fefo') }}">Batches | FEFO</a></li>
                        </ul>
                    </div>

                    <!-- Supplier and Purchasing -->
                    <div class="sm:flex sm:items-center sm:ms-6 dropdown-center">
                        <button class="btn btn-secondary dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown">
                            Supplier and Purchasing
                        </button>

                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('suppliers.create') }}">Create Supplier</a></li>
                            <li><a class="dropdown-item" href="{{ route('suppliers.index') }}">Suppliers Listings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('purchases.create') }}">Create Purchase</a></li>
                            <li><a class="dropdown-item" href="{{ route('purchases.index') }}">Purchase Listings</a></li>
                            <li><a class="dropdown-item" href="{{ route('supplier_accounts.index') }}">Suppliers Accounts</a></li>
                        </ul>
                    </div>

                    <!-- Accounting -->
                    <div class="sm:flex sm:items-center sm:ms-6 dropdown-center">
                        <button class="btn btn-secondary dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown">
                            Accounting
                        </button>

                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('accounting.dashboard') }}">Accounting Dashboard</a></li>
                            <li><a class="dropdown-item" href="{{ route('accounting.reconciliation') }}">Accounting Reconciliation</a></li>
                            <li><a class="dropdown-item" href="{{ route('accounting.payment_reconciliation.create') }}">Digital Payment Reconciliation</a></li>
                            <li><a class="dropdown-item" href="{{ route('accounting.cash_closing.reviews') }}">Manager Cash Closing Reviews</a></li>
                            <li><a class="dropdown-item" href="{{ route('accounting.payment_reconciliation.reviews') }}">Manager Digital Reconciliation Reviews</a></li>
                        </ul>
                    </div>

                    <!-- Sales and POS -->
                    <div class="sm:flex sm:items-center sm:ms-6 dropdown-center">
                        <button class="btn btn-secondary dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown">
                            Sales and POS
                        </button>

                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('sales.index') }}">Sales List</a></li>
                            <li><a class="dropdown-item" href="{{ route('sales.create') }}">Create Sales</a></li>
                        </ul>
                    </div>

                </div>
            </div>

            <!-- Right Side: Pharmacy Selector and User Profile -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">

                @if($availablePharmacies->isNotEmpty())

                    <form method="POST"
                          action="{{ route('pharmacies.select.store') }}"
                          class="d-flex align-items-center gap-2">

                        @csrf

                        <label for="desktop_pharmacy_id"
                               class="text-sm text-gray-600 mb-0">
                            Pharmacy:
                        </label>

                        <select name="pharmacy_id"
                                id="desktop_pharmacy_id"
                                class="form-select form-select-sm"
                                style="min-width: 170px;"
                                onchange="this.form.submit()">

                            <option value="" disabled
                                {{ !$activePharmacyId ? 'selected' : '' }}>
                                Select Pharmacy
                            </option>

                            @foreach($availablePharmacies as $pharmacy)
                                <option value="{{ $pharmacy->id }}"
                                    {{ (int) $activePharmacyId === $pharmacy->id ? 'selected' : '' }}>
                                    {{ $pharmacy->name }}
                                </option>
                            @endforeach

                        </select>

                    </form>

                @endif

                <!-- Settings Dropdown -->
                <x-dropdown align="right" width="48">

                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">

                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4"
                                     xmlns="http://www.w3.org/2000/svg"
                                     viewBox="0 0 20 20">

                                    <path fill-rule="evenodd"
                                          d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                          clip-rule="evenodd" />

                                </svg>
                            </div>

                        </button>
                    </x-slot>

                    <x-slot name="content">

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>

                    </x-slot>

                </x-dropdown>

            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">

                <button @click="open = ! open"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none">

                    <svg class="h-6 w-6"
                         stroke="currentColor"
                         fill="none"
                         viewBox="0 0 24 24">

                        <path :class="{'hidden': open, 'inline-flex': ! open}"
                              class="inline-flex"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M4 6h16M4 12h16M4 18h16" />

                        <path :class="{'hidden': ! open, 'inline-flex': open}"
                              class="hidden"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M6 18L18 6M6 6l12 12" />

                    </svg>

                </button>

            </div>

        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}"
         class="hidden sm:hidden">

        <!-- Mobile Pharmacy Selector -->
        @if($availablePharmacies->isNotEmpty())

            <div class="px-4 py-3 border-b border-gray-200">

                <label for="mobile_pharmacy_id"
                       class="block text-sm font-medium text-gray-700 mb-2">
                    Select Pharmacy
                </label>

                <form method="POST"
                      action="{{ route('pharmacies.select.store') }}">

                    @csrf

                    <select name="pharmacy_id"
                            id="mobile_pharmacy_id"
                            class="form-select w-full"
                            onchange="this.form.submit()">

                        @foreach($availablePharmacies as $pharmacy)
                            <option value="{{ $pharmacy->id }}"
                                {{ (int) $activePharmacyId === $pharmacy->id ? 'selected' : '' }}>
                                {{ $pharmacy->name }}
                            </option>
                        @endforeach

                    </select>

                </form>

            </div>

        @endif

        <div class="pt-2 pb-3 space-y-1">

            <x-responsive-nav-link :href="route('dashboard')"
                                   :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">

            <div class="px-4">
                <div class="font-medium text-base text-gray-800">
                    {{ Auth::user()->name }}
                </div>

                <div class="font-medium text-sm text-gray-500">
                    {{ Auth::user()->email }}
                </div>
            </div>

            <div class="mt-3 space-y-1">

                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                        onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>

            </div>
        </div>

    </div>

</nav>
