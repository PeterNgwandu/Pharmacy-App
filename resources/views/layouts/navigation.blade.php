@php
    $currentUser = Auth::user();

    $isSuperAdmin = $currentUser
        ? \Illuminate\Support\Facades\DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', $currentUser->getMorphClass())
            ->where('model_has_roles.model_id', $currentUser->id)
            ->where('roles.name', 'super-admin')
            ->whereNull('roles.team_id')
            ->exists()
        : false;

    if ($currentUser && $isSuperAdmin) {
        // Super Admin can access every active pharmacy.
        $availablePharmacies = \App\Models\Pharmacy::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    } elseif ($currentUser) {
        // Other users can access only their assigned active pharmacies.
        $availablePharmacies = $currentUser->pharmacies()
            ->where('pharmacies.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('pharmacies.name')
            ->get();
    } else {
        $availablePharmacies = collect();
    }

    $activePharmacyId = session('active_pharmacy_id');
@endphp


<nav x-data="{ open: false }" class="pharmago-navbar">

    {{-- ========================================================= --}}
    {{-- DESKTOP NAVIGATION --}}
    {{-- ========================================================= --}}

    <div class="container-fluid px-3 px-lg-4">

        <div class="pharmago-nav-inner">

            {{-- BRAND LOGO --}}
            <a href="{{ route('dashboard') }}" class="pharmago-brand">

                <span class="pharmago-logo">
                    <i class="bi bi-capsule"></i>
                </span>

                <span class="pharmago-brand-text">
                    Pharma<span>Go</span>
                </span>

            </a>


            {{-- DESKTOP MENU --}}
            <div class="pharmago-desktop-menu">

                {{-- Manage Users --}}
                <div class="dropdown">

                    <button class="pharmago-nav-link dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <i class="bi bi-people me-1"></i>
                        Users

                    </button>

                    <ul class="dropdown-menu pharmago-dropdown-menu">

                        <li>
                            <a class="dropdown-item" href="{{ route('users.index') }}">
                                <i class="bi bi-list-ul me-2"></i>
                                View Users
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('users.create') }}">
                                <i class="bi bi-person-plus me-2"></i>
                                Create User
                            </a>
                        </li>

                        
                        @role('admin')
                        <li>
                            <a class="dropdown-item {{ request()->routeIs('pharmacies.*') ? 'active' : '' }}"
                            href="{{ route('pharmacies.index') }}">
                                <i class="bi bi-hospital me-2"></i>
                                Pharmacy Management
                            </a>
                        </li>
                        @endrole


                    </ul>

                </div>


                {{-- Inventory --}}
                <div class="dropdown">

                    <button class="pharmago-nav-link dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <i class="bi bi-box-seam me-1"></i>
                        Inventory

                    </button>

                    <ul class="dropdown-menu pharmago-dropdown-menu">

                        <li>
                            <a class="dropdown-item" href="{{ route('medicines.index') }}">
                                <i class="bi bi-capsule me-2"></i>
                                Medicine Master
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('categories.index') }}">
                                <i class="bi bi-tags me-2"></i>
                                Categories & Dosage Forms
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('medicines_batch.index') }}">
                                <i class="bi bi-boxes me-2"></i>
                                Batch Listings
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('medicines.create') }}">
                                <i class="bi bi-plus-circle me-2"></i>
                                Create Medicine
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('medicines_batch.create') }}">
                                <i class="bi bi-truck me-2"></i>
                                Receive Medicine
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('stock_levels.index') }}">
                                <i class="bi bi-clipboard-data me-2"></i>
                                Stock Levels
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('dashboard') }}">
                                <i class="bi bi-sliders me-2"></i>
                                Stock Alert Dashboard
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('stock_movement.adjustment') }}">
                                <i class="bi bi-sliders me-2"></i>
                                Stock Adjustments
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('stock_movement.listings') }}">
                                <i class="bi bi-arrow-left-right me-2"></i>
                                Stock Movements
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('medicine_batches.fefo') }}">
                                <i class="bi bi-calendar-check me-2"></i>
                                Batches & FEFO
                            </a>
                        </li>

                    </ul>

                </div>


                {{-- Purchasing --}}
                <div class="dropdown">

                    <button class="pharmago-nav-link dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <i class="bi bi-cart3 me-1"></i>
                        Purchasing

                    </button>

                    <ul class="dropdown-menu pharmago-dropdown-menu">

                        <li>
                            <a class="dropdown-item" href="{{ route('suppliers.index') }}">
                                <i class="bi bi-building me-2"></i>
                                Suppliers
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('suppliers.create') }}">
                                <i class="bi bi-person-plus me-2"></i>
                                Create Supplier
                            </a>
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <a class="dropdown-item" href="{{ route('purchases.index') }}">
                                <i class="bi bi-receipt me-2"></i>
                                Purchase Listings
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('purchases.create') }}">
                                <i class="bi bi-plus-circle me-2"></i>
                                Create Purchase
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('supplier_accounts.index') }}">
                                <i class="bi bi-wallet2 me-2"></i>
                                Supplier Accounts
                            </a>
                        </li>

                    </ul>

                </div>


                {{-- Accounting --}}
                <div class="dropdown">

                    <button class="pharmago-nav-link dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <i class="bi bi-calculator me-1"></i>
                        Accounting

                    </button>

                    <ul class="dropdown-menu pharmago-dropdown-menu">

                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.dashboard') }}">
                                <i class="bi bi-speedometer2 me-2"></i>
                                Accounting Dashboard
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.reconciliation') }}">
                                <i class="bi bi-arrow-left-right me-2"></i>
                                Reconciliation
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.payment_reconciliation.create') }}">
                                <i class="bi bi-credit-card me-2"></i>
                                Digital Payment Reconciliation
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.cash_closing.reviews') }}">
                                <i class="bi bi-cash-stack me-2"></i>
                                Cash Closing Reviews
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.payment_reconciliation.reviews') }}">
                                <i class="bi bi-check2-circle me-2"></i>
                                Digital Reconciliation Reviews
                            </a>
                        </li>

                    </ul>

                </div>


                {{-- Sales --}}
                <div class="dropdown">

                    <button class="pharmago-nav-link dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <i class="bi bi-bag-check me-1"></i>
                        Sales & POS

                    </button>

                    <ul class="dropdown-menu pharmago-dropdown-menu">

                        <li>
                            <a class="dropdown-item" href="{{ route('sales.index') }}">
                                <i class="bi bi-receipt me-2"></i>
                                Sales Listings
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="{{ route('sales.create') }}">
                                <i class="bi bi-cart-plus me-2"></i>
                                New Sale
                            </a>
                        </li>

                    </ul>

                </div>

            </div>


            {{-- RIGHT SIDE --}}
            <div class="pharmago-nav-right">


                {{-- PHARMACY SELECTOR --}}
                @if($availablePharmacies->isNotEmpty())

                    <form method="POST"
                          action="{{ route('pharmacies.select.store') }}"
                          class="pharmago-pharmacy-form">

                        @csrf

                        <i class="bi bi-hospital text-primary"></i>

                        <select name="pharmacy_id"
                                id="desktop_pharmacy_id"
                                class="pharmago-pharmacy-select"
                                onchange="this.form.submit()">

                            @foreach($availablePharmacies as $pharmacy)

                                <option value="{{ $pharmacy->id }}"
                                    {{ (int) $activePharmacyId === $pharmacy->id ? 'selected' : '' }}>

                                    {{ $pharmacy->name }}

                                </option>

                            @endforeach

                        </select>

                    </form>

                @endif


                {{-- USER PROFILE --}}
                <x-dropdown align="right" width="48">

                    <x-slot name="trigger">

                        <button class="pharmago-user-button">

                            <span class="pharmago-user-avatar">
                                <i class="bi bi-person"></i>
                            </span>

                            <span class="pharmago-user-name">
                                {{ Auth::user()->name }}
                            </span>

                            <i class="bi bi-chevron-down small"></i>

                        </button>

                    </x-slot>


                    <x-slot name="content">

                        <div class="px-3 py-2 border-bottom">

                            <div class="fw-semibold text-gray-800">
                                {{ Auth::user()->name }}
                            </div>

                            <div class="small text-muted">
                                {{ Auth::user()->email }}
                            </div>

                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            <i class="bi bi-person-gear me-2"></i>
                            Profile Settings
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">

                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">

                                <i class="bi bi-box-arrow-right me-2"></i>
                                Log Out

                            </x-dropdown-link>

                        </form>

                    </x-slot>

                </x-dropdown>

            </div>


            {{-- MOBILE MENU BUTTON --}}
            <button @click="open = !open"
                    class="pharmago-mobile-toggle"
                    type="button"
                    aria-label="Toggle navigation">

                <i :class="open ? 'bi bi-x-lg' : 'bi bi-list'"></i>

            </button>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- MOBILE NAVIGATION --}}
    {{-- ========================================================= --}}

    <div x-show="open"
         x-transition
         class="pharmago-mobile-menu"
         style="display: none;">

        {{-- MOBILE PHARMACY SELECTOR --}}
        @if($availablePharmacies->isNotEmpty())

            <div class="pharmago-mobile-pharmacy">

                <label for="mobile_pharmacy_id">
                    <i class="bi bi-hospital me-2"></i>
                    Active Pharmacy
                </label>

                <form method="POST"
                      action="{{ route('pharmacies.select.store') }}">

                    @csrf

                    <select name="pharmacy_id"
                            id="mobile_pharmacy_id"
                            class="form-select"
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


        {{-- DASHBOARD --}}
        <a href="{{ route('dashboard') }}" class="pharmago-mobile-link">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>


        {{-- USERS --}}
        <div class="pharmago-mobile-group-title">
            USERS
        </div>

        <a href="{{ route('users.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-people"></i>
            View Users
        </a>

        <a href="{{ route('users.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-person-plus"></i>
            Create User
        </a>


        {{-- INVENTORY --}}
        <div class="pharmago-mobile-group-title">
            INVENTORY
        </div>

        <a href="{{ route('medicines.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-capsule"></i>
            Medicine Master
        </a>

        <a href="{{ route('categories.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-tags"></i>
            Categories & Dosage Forms
        </a>

        <a href="{{ route('medicines_batch.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-boxes"></i>
            Batch Listings
        </a>

        <a href="{{ route('medicines.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-plus-circle"></i>
            Create Medicine
        </a>

        <a href="{{ route('medicines_batch.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-truck"></i>
            Receive Medicine
        </a>

        <a href="{{ route('stock_levels.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-clipboard-data"></i>
            Stock Levels
        </a>

        <a href="{{ route('stock_movement.adjustment') }}" class="pharmago-mobile-link">
            <i class="bi bi-sliders"></i>
            Stock Adjustments
        </a>

        <a href="{{ route('stock_movement.listings') }}" class="pharmago-mobile-link">
            <i class="bi bi-arrow-left-right"></i>
            Stock Movements
        </a>

        <a href="{{ route('medicine_batches.fefo') }}" class="pharmago-mobile-link">
            <i class="bi bi-calendar-check"></i>
            Batches & FEFO
        </a>


        {{-- PURCHASING --}}
        <div class="pharmago-mobile-group-title">
            PURCHASING
        </div>

        <a href="{{ route('suppliers.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-building"></i>
            Suppliers
        </a>

        <a href="{{ route('suppliers.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-person-plus"></i>
            Create Supplier
        </a>

        <a href="{{ route('purchases.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-receipt"></i>
            Purchase Listings
        </a>

        <a href="{{ route('purchases.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-cart-plus"></i>
            Create Purchase
        </a>

        <a href="{{ route('supplier_accounts.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-wallet2"></i>
            Supplier Accounts
        </a>


        {{-- ACCOUNTING --}}
        <div class="pharmago-mobile-group-title">
            ACCOUNTING
        </div>

        <a href="{{ route('accounting.dashboard') }}" class="pharmago-mobile-link">
            <i class="bi bi-speedometer2"></i>
            Accounting Dashboard
        </a>

        <a href="{{ route('accounting.reconciliation') }}" class="pharmago-mobile-link">
            <i class="bi bi-arrow-left-right"></i>
            Reconciliation
        </a>

        <a href="{{ route('accounting.payment_reconciliation.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-credit-card"></i>
            Digital Payment Reconciliation
        </a>

        <a href="{{ route('accounting.cash_closing.reviews') }}" class="pharmago-mobile-link">
            <i class="bi bi-cash-stack"></i>
            Cash Closing Reviews
        </a>

        <a href="{{ route('accounting.payment_reconciliation.reviews') }}" class="pharmago-mobile-link">
            <i class="bi bi-check2-circle"></i>
            Digital Reconciliation Reviews
        </a>


        {{-- SALES --}}
        <div class="pharmago-mobile-group-title">
            SALES & POS
        </div>

        <a href="{{ route('sales.index') }}" class="pharmago-mobile-link">
            <i class="bi bi-receipt"></i>
            Sales Listings
        </a>

        <a href="{{ route('sales.create') }}" class="pharmago-mobile-link">
            <i class="bi bi-cart-plus"></i>
            New Sale
        </a>


        {{-- USER ACCOUNT --}}
        <div class="pharmago-mobile-group-title">
            MY ACCOUNT
        </div>

        <a href="{{ route('profile.edit') }}" class="pharmago-mobile-link">
            <i class="bi bi-person-gear"></i>
            Profile Settings
        </a>

        <form method="POST" action="{{ route('logout') }}">

            @csrf

            <button type="submit" class="pharmago-mobile-link pharmago-mobile-logout">
                <i class="bi bi-box-arrow-right"></i>
                Log Out
            </button>

        </form>

    </div>

</nav>


{{-- ========================================================= --}}
{{-- PHARMAGO NAVIGATION STYLES --}}
{{-- ========================================================= --}}

<style>

    .pharmago-navbar {
        background: #ffffff;
        border-bottom: 1px solid #e9edf2;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        position: relative;
        z-index: 1000;
    }

    .pharmago-nav-inner {
        min-height: 70px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
    }

    /* BRAND */

    .pharmago-brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        flex-shrink: 0;
    }

    .pharmago-logo {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #2563eb, #0ea5e9);
        color: #ffffff;
        font-size: 23px;
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.2);
    }

    .pharmago-brand-text {
        font-size: 1.35rem;
        font-weight: 700;
        letter-spacing: -0.6px;
        color: #1e293b;
    }

    .pharmago-brand-text span {
        color: #2563eb;
    }


    /* DESKTOP MENU */

    .pharmago-desktop-menu {
        display: flex;
        align-items: center;
        gap: 5px;
        flex: 1;
        justify-content: center;
    }

    .pharmago-nav-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.875rem;
        font-weight: 500;
        padding: 11px 13px;
        border-radius: 8px;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .pharmago-nav-link:hover,
    .pharmago-nav-link:focus {
        background: #f1f5f9;
        color: #2563eb;
    }

    .pharmago-nav-link::after {
        margin-left: 4px;
        font-size: 0.7rem;
    }


    /* DROPDOWN */

    .pharmago-dropdown-menu {
        min-width: 235px;
        border: 1px solid #e9edf2;
        border-radius: 10px;
        padding: 7px;
        margin-top: 8px !important;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.10);
    }

    .pharmago-dropdown-menu .dropdown-item {
        display: flex;
        align-items: center;
        padding: 10px 12px;
        font-size: 0.875rem;
        color: #475569;
        border-radius: 6px;
        transition: all 0.15s ease;
    }

    .pharmago-dropdown-menu .dropdown-item i {
        color: #64748b;
        width: 18px;
    }

    .pharmago-dropdown-menu .dropdown-item:hover {
        background: #eff6ff;
        color: #2563eb;
    }

    .pharmago-dropdown-menu .dropdown-item:hover i {
        color: #2563eb;
    }


    /* RIGHT SIDE */

    .pharmago-nav-right {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-shrink: 0;
    }


    /* PHARMACY SELECTOR */

    .pharmago-pharmacy-form {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 10px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
    }

    .pharmago-pharmacy-select {
        border: none;
        outline: none;
        background: transparent;
        color: #334155;
        font-size: 0.83rem;
        font-weight: 500;
        min-width: 125px;
        max-width: 190px;
        cursor: pointer;
    }


    /* USER PROFILE */

    .pharmago-user-button {
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        border-radius: 8px;
        padding: 6px 10px;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.2s ease;
    }

    .pharmago-user-button:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    .pharmago-user-avatar {
        width: 29px;
        height: 29px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 50%;
        font-size: 0.95rem;
    }

    .pharmago-user-name {
        max-width: 120px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }


    /* MOBILE */

    .pharmago-mobile-toggle {
        display: none;
        width: 42px;
        height: 42px;
        align-items: center;
        justify-content: center;
        background: #f1f5f9;
        border: none;
        border-radius: 8px;
        color: #334155;
        font-size: 1.4rem;
    }

    .pharmago-mobile-menu {
        max-height: calc(100vh - 70px);
        overflow-y: auto;
        padding: 12px 16px 20px;
        border-top: 1px solid #edf0f4;
        background: #ffffff;
    }

    .pharmago-mobile-group-title {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #94a3b8;
        padding: 16px 10px 7px;
    }

    .pharmago-mobile-link {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 11px 12px;
        color: #475569;
        text-decoration: none;
        font-size: 0.9rem;
        font-weight: 500;
        background: transparent;
        border: none;
        border-radius: 8px;
        text-align: left;
    }

    .pharmago-mobile-link i {
        width: 20px;
        font-size: 1rem;
        color: #64748b;
    }

    .pharmago-mobile-link:hover {
        background: #eff6ff;
        color: #2563eb;
    }

    .pharmago-mobile-link:hover i {
        color: #2563eb;
    }

    .pharmago-mobile-logout {
        color: #dc2626;
    }

    .pharmago-mobile-logout i {
        color: #dc2626;
    }

    .pharmago-mobile-pharmacy {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 13px;
        margin-bottom: 12px;
    }

    .pharmago-mobile-pharmacy label {
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 8px;
    }


    /* RESPONSIVE */

    @media (max-width: 1400px) {

        .pharmago-nav-inner {
            gap: 12px;
        }

        .pharmago-desktop-menu {
            gap: 0;
        }

        .pharmago-nav-link {
            padding: 10px 8px;
            font-size: 0.8rem;
        }

        .pharmago-nav-right {
            gap: 8px;
        }

        .pharmago-user-name {
            max-width: 90px;
        }

    }

    @media (max-width: 1100px) {

        .pharmago-desktop-menu {
            display: none;
        }

        .pharmago-nav-right {
            margin-left: auto;
        }

        .pharmago-mobile-toggle {
            display: inline-flex;
        }

        .pharmago-nav-inner {
            min-height: 64px;
        }

    }

    @media (max-width: 575px) {

        .pharmago-brand-text {
            font-size: 1.2rem;
        }

        .pharmago-logo {
            width: 36px;
            height: 36px;
            font-size: 21px;
        }

        .pharmago-nav-right {
            display: none;
        }

        .pharmago-mobile-toggle {
            margin-left: auto;
        }

    }

</style>
