<?php

use App\Http\Controllers\AccountingContoller;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DosageFormController;
use App\Http\Controllers\MedicineBatchController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\PharmacySelectionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierAccountController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierPaymentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\StockLevelController;
use App\Http\Controllers\StockAlertDashboardController;
use App\Http\Controllers\PharmacyVatSettingsController;
use App\Http\Controllers\PharmacyUserAssignmentController;
use App\Http\Controllers\PharmacyController;
use Illuminate\Support\Facades\Route;


// ============================================================
// PUBLIC ROUTES
// ============================================================

Route::get('/', function () {
    return view('login');
});


// ============================================================
// AUTHENTICATED ROUTES (NO PHARMACY SELECTION REQUIRED)
// ============================================================

Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');


    // Pharmacy Selection
    Route::get('/select-pharmacy', [PharmacySelectionController::class, 'index'])
        ->name('pharmacies.select');

    Route::post('/select-pharmacy', [PharmacySelectionController::class, 'store'])
        ->name('pharmacies.select.store');

});


// ============================================================
// PHARMACY BUSINESS ROUTES
// Requires authentication and an active pharmacy.
// EnsureActivePharmacy sets the Spatie team before role checks.
// ============================================================

Route::middleware(['auth', 'active.pharmacy'])->group(function () {

    // --------------------------------------------------------
    // DASHBOARD
    // --------------------------------------------------------

    Route::get('/dashboard', [StockAlertDashboardController::class, 'index'])
        ->middleware('verified')
        ->name('dashboard');


    // --------------------------------------------------------
    // PHARMACY USER MANAGEMENT
    // Pharmacy Admin and Super Admin
    // --------------------------------------------------------

    Route::middleware('role:pharmacy-admin|super-admin')->group(function () {

        Route::get('/users/index', [UserController::class, 'index'])
            ->name('users.index');

        Route::get('/users/create', [UserController::class, 'create'])
            ->name('users.create');

        Route::post('/user/store', [UserController::class, 'store'])
            ->name('user.store');

        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->name('users.edit');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');

        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->name('users.destroy');

    });


    // --------------------------------------------------------
    // MEDICINES
    // --------------------------------------------------------

    Route::get('/medicines/index', [MedicineController::class, 'index'])
        ->name('medicines.index');

    Route::get('/medicines/create', [MedicineController::class, 'create'])
        ->name('medicines.create');

    Route::get('/medicines/{medicine}/edit', [MedicineController::class, 'edit'])
        ->name('medicines.edit');

    Route::put('/medicines/{medicine}', [MedicineController::class, 'update'])
        ->name('medicines.update');

    Route::post('/medicines/store', [MedicineController::class, 'store'])
        ->name('medicines.store');

    Route::delete('/medicines/{medicine}', [MedicineController::class, 'destroy'])
        ->name('medicines.destroy');


    // --------------------------------------------------------
    // CATEGORIES
    // --------------------------------------------------------

    Route::get('/categories/index', [CategoryController::class, 'index'])
        ->name('categories.index');

    Route::post('/categories/create', [CategoryController::class, 'store'])
        ->name('categories.create');

    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->name('categories.update');

    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->name('categories.destroy');


    // --------------------------------------------------------
    // DOSAGE FORMS
    // --------------------------------------------------------

    Route::post('/dosage_forms/store', [DosageFormController::class, 'store'])
        ->name('dosage_forms.store');

    Route::put('/dosage_forms/{dosageForm}', [DosageFormController::class, 'update'])
        ->name('dosage_forms.update');

    Route::delete('/dosage_forms/{dosageForm}', [DosageFormController::class, 'destroy'])
        ->name('dosage_forms.destroy');


    // --------------------------------------------------------
    // MEDICINE BATCHES
    // --------------------------------------------------------

    Route::get('/medicine/batch/index', [MedicineBatchController::class, 'index'])
        ->name('medicines_batch.index');

    Route::get('/medicine/batch/create', [MedicineBatchController::class, 'create'])
        ->name('medicines_batch.create');

    Route::get('/medicine/batch/{medicineBatch}/edit', [MedicineBatchController::class, 'edit'])
        ->name('medicines_batch.edit');

    Route::put('/medicine/batch/{medicineBatch}/update', [MedicineBatchController::class, 'update'])
        ->name('medicines_batch.update');

    Route::post('/medicine/batch/store', [MedicineBatchController::class, 'store'])
        ->name('medicines_batch.store');

    Route::delete('/medicine/batch/{medicineBatch}', [MedicineBatchController::class, 'destroy'])
        ->name('medicines_batch.destroy');


    // --------------------------------------------------------
    // STOCK MOVEMENTS
    // --------------------------------------------------------

    Route::get('medicine/stock-movements/listings', [StockMovementController::class, 'index'])
        ->name('stock_movement.listings');

    Route::get('medicine/stock-movements/adjustment', [StockMovementController::class, 'createAdjustment'])
        ->name('stock_movement.adjustment');

    Route::post('/medicine/stock-movement/adjustment', [StockMovementController::class, 'adjustmentStore'])
        ->name('stock_movement.adjustmentStore');


    // --------------------------------------------------------
    // FEFO
    // --------------------------------------------------------

    Route::get('/medicine/batches/fefo', [MedicineBatchController::class, 'testFefo'])
        ->name('medicine_batches.fefo');


    // --------------------------------------------------------
    // STOCK LEVELS
    // --------------------------------------------------------

    Route::get('/medicine/stock-levels', [StockLevelController::class, 'index'])
        ->name('stock_levels.index');


    // --------------------------------------------------------
    // SALES / POS
    // --------------------------------------------------------

    Route::get('pos/sales', [SalesController::class, 'index'])
        ->name('sales.index');

    Route::get('pos/sales/create', [SalesController::class, 'create'])
        ->name('sales.create');

    Route::post('pos/sales/', [SalesController::class, 'store'])
        ->name('sales.store');

    Route::get('pos/sales/{sale}', [SalesController::class, 'show'])
        ->name('sales.show');

    Route::post('pos/sales/preview', [SalesController::class, 'preview'])
        ->name('sales.preview');

    Route::get('pos/sales/{sale}/print', [SalesController::class, 'print'])
        ->name('sales.print');

    Route::get('/sales/{sale}/download-pdf', [SalesController::class, 'downloadPdf'])
        ->name('sales.downloadPdf');


    // --------------------------------------------------------
    // SUPPLIERS
    // --------------------------------------------------------

    Route::get('system/supplier', [SupplierController::class, 'create'])
        ->name('suppliers.create');

    Route::post('system/supplier/create', [SupplierController::class, 'store'])
        ->name('suppliers.store');

    Route::get('system/suppliers/listing', [SupplierController::class, 'index'])
        ->name('suppliers.index');

    Route::get('system/suppliers/edit/{supplier}', [SupplierController::class, 'edit'])
        ->name('suppliers.edit');

    Route::get('system/suppliers/{supplier}', [SupplierController::class, 'show'])
        ->name('suppliers.show');

    Route::put('system/suppliers/update/{supplier}', [SupplierController::class, 'update'])
        ->name('suppliers.update');

    Route::delete('system/suppliers/delete/{supplier}', [SupplierController::class, 'destroy'])
        ->name('supplier.destroy');


    // --------------------------------------------------------
    // PURCHASES
    // --------------------------------------------------------

    Route::get('system/purchases', [PurchaseController::class, 'index'])
        ->name('purchases.index');

    Route::get('system/purchase/create', [PurchaseController::class, 'create'])
        ->name('purchases.create');

    Route::get('system/purchases/purchase/{purchase}', [PurchaseController::class, 'show'])
        ->name('purchases.show');

    Route::post('system/purchases/purchase/store', [PurchaseController::class, 'store'])
        ->name('purchases.store');

    Route::post('system/purchases/{purchase}/receive', [PurchaseController::class, 'receive'])
        ->name('purchases.receive');


    // --------------------------------------------------------
    // SUPPLIER PAYMENTS
    // --------------------------------------------------------

    Route::post('system/purchases/{purchase}/payments', [SupplierPaymentController::class, 'store'])
        ->name('supplier_payments.store');


    // --------------------------------------------------------
    // SUPPLIER ACCOUNTS
    // --------------------------------------------------------

    Route::get('system/supplier-accounts', [SupplierAccountController::class, 'index'])
        ->name('supplier_accounts.index');

    Route::get('system/supplier-accounts/{supplier}', [SupplierAccountController::class, 'show'])
        ->name('supplier_accounts.show');


    // --------------------------------------------------------
    // ACCOUNTING DASHBOARD AND RECONCILIATION
    // --------------------------------------------------------

    Route::get('system/accounting/dashboard', [AccountingContoller::class, 'dashboard'])
        ->name('accounting.dashboard');

    Route::get('system/accounting/reconciliation', [AccountingContoller::class, 'reconciliation'])
        ->name('accounting.reconciliation');


    // --------------------------------------------------------
    // CASH CLOSING
    // --------------------------------------------------------

    Route::get('system/accounting/cash-closing', [AccountingContoller::class, 'createCashClosing'])
        ->name('accounting.cash_closing.create');

    Route::post('system/accounting/cash-closing', [AccountingContoller::class, 'storeCashClosing'])
        ->name('accounting.cash_closing.store');


    // --------------------------------------------------------
    // MANUAL PAYMENT RECONCILIATION
    // --------------------------------------------------------

    Route::get(
        'system/accounting/payment-reconciliation/create',
        [AccountingContoller::class, 'createPaymentReconciliation']
    )->name('accounting.payment_reconciliation.create');

    Route::post(
        'system/accounting/payment-reconciliation',
        [AccountingContoller::class, 'storePaymentReconciliation']
    )->name('accounting.payment_reconciliation.store');


    // --------------------------------------------------------
    // MANAGER APPROVAL ROUTES
    // Pharmacy Admin and Super Admin
    // --------------------------------------------------------

    Route::middleware('role:pharmacy-admin|super-admin')->group(function () {

        // Cash Closing Reviews
        Route::get(
            'system/accounting/cash-closing/reviews',
            [AccountingContoller::class, 'cashClosingReviews']
        )->name('accounting.cash_closing.reviews');

        Route::post(
            'system/accounting/cash-closing/{cashClosing}/approve',
            [AccountingContoller::class, 'approveCashClosing']
        )->name('accounting.cash_closing.approve');

        Route::post(
            'system/accounting/cash-closing/{cashClosing}/reject',
            [AccountingContoller::class, 'rejectCashClosing']
        )->name('accounting.cash_closing.reject');


        // Payment Reconciliation Reviews
        Route::get(
            'system/accounting/payment-reconciliation/reviews',
            [AccountingContoller::class, 'paymentReconciliationReviews']
        )->name('accounting.payment_reconciliation.reviews');

        Route::post(
            'system/accounting/payment-reconciliation/{paymentReconciliation}/approve',
            [AccountingContoller::class, 'approvePaymentReconciliation']
        )->name('accounting.payment_reconciliation.approve');

        Route::post(
            'system/accounting/payment-reconciliation/{paymentReconciliation}/reject',
            [AccountingContoller::class, 'rejectPaymentReconciliation']
        )->name('accounting.payment_reconciliation.reject');

    });

});


// ============================================================
// GLOBAL PHARMACY MANAGEMENT ROUTES
// Super Admin only.
// No active pharmacy selection is required.
// ============================================================

Route::middleware([
    'auth',
    'verified',
    'can:manage-system',
])->group(function () {

    // --------------------------------------------------------
    // PHARMACY USER ASSIGNMENT
    // --------------------------------------------------------

    Route::get(
        'pharmacies/{pharmacy}/users',
        [PharmacyUserAssignmentController::class, 'index']
    )->name('pharmacies.users.index');

    Route::post(
        'pharmacies/{pharmacy}/users',
        [PharmacyUserAssignmentController::class, 'store']
    )->name('pharmacies.users.store');

    Route::patch(
        'pharmacies/{pharmacy}/users/{user}/toggle-status',
        [PharmacyUserAssignmentController::class, 'toggleStatus']
    )->name('pharmacies.users.toggle-status');

    Route::delete(
        'pharmacies/{pharmacy}/users/{user}',
        [PharmacyUserAssignmentController::class, 'destroy']
    )->name('pharmacies.users.destroy');


    // --------------------------------------------------------
    // PHARMACY MANAGEMENT
    // --------------------------------------------------------

    Route::get('/system/pharmacies', [PharmacyController::class, 'index'])
        ->name('pharmacies.index');

    Route::get('/system/pharmacies/create', [PharmacyController::class, 'create'])
        ->name('pharmacies.create');

    Route::post('/system/pharmacies', [PharmacyController::class, 'store'])
        ->name('pharmacies.store');

    Route::get('/system/pharmacies/{pharmacy}/edit', [PharmacyController::class, 'edit'])
        ->name('pharmacies.edit');

    Route::put('/system/pharmacies/{pharmacy}', [PharmacyController::class, 'update'])
        ->name('pharmacies.update');

    Route::patch('/system/pharmacies/{pharmacy}/toggle-status', [
        PharmacyController::class,
        'toggleStatus',
    ])->name('pharmacies.toggle-status');


    // --------------------------------------------------------
    // PHARMACY VAT SETTINGS
    // Kept here pending controller review.
    // --------------------------------------------------------

    Route::get('/pharmacy/vat-settings', [
        PharmacyVatSettingsController::class,
        'edit',
    ])->name('pharmacy.vat-settings.edit');

    Route::put('/pharmacy/vat-settings', [
        PharmacyVatSettingsController::class,
        'update',
    ])->name('pharmacy.vat-settings.update');

});


// ============================================================
// AUTH ROUTES
// ============================================================

require __DIR__.'/auth.php';
