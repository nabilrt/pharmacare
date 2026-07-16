<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// Language switch (available to everyone)
Route::get('locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

// Guest
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});

Route::post('logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Authenticated app
Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Medicines — everyone can view; admin/pharmacist can manage
    Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index');
    Route::get('medicines/{medicine}', [MedicineController::class, 'show'])->name('medicines.show');
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::get('medicines-create/new', [MedicineController::class, 'create'])->name('medicines.create');
        Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store');
        Route::get('medicines/{medicine}/edit', [MedicineController::class, 'edit'])->name('medicines.edit');
        Route::put('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update');
        Route::delete('medicines/{medicine}', [MedicineController::class, 'destroy'])->name('medicines.destroy');
    });

    // Medicine search (JSON) — used by pickers/POS
    Route::get('api/medicines/search', [MedicineController::class, 'search'])->name('medicines.search');
    Route::get('api/medicines/barcode', [MedicineController::class, 'barcode'])->name('medicines.barcode');

    // Sales — everyone can view; admin/cashier can sell via POS
    Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::get('sales/{sale}/invoice.pdf', [SaleController::class, 'invoicePdf'])->name('sales.invoice.pdf');

    Route::middleware('role:admin,cashier')->group(function () {
        Route::get('pos', [PosController::class, 'index'])->name('pos');
        Route::post('pos/sale', [SaleController::class, 'store'])->name('pos.sale');
        Route::post('pos/drawer', [PosController::class, 'openDrawer'])->name('pos.drawer');
    });
    Route::delete('sales/{sale}', [SaleController::class, 'destroy'])->name('sales.destroy')->middleware('role:admin');

    // Customers — everyone can view/manage
    Route::post('customers/{customer}/clear-due', [CustomerController::class, 'clearDue'])->name('customers.clear-due');
    Route::resource('customers', CustomerController::class);

    // Reports — admin/pharmacist
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
        Route::get('reports/export/sales', [ReportController::class, 'exportSales'])->name('reports.export.sales');
    });

    // Inventory — admin/pharmacist
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/add', [InventoryController::class, 'create'])->name('inventory.create');
        Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('inventory/{batch}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
        Route::put('inventory/{batch}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('inventory/{batch}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

        // Suppliers
        Route::resource('suppliers', SupplierController::class)->except('show');
        Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');

        // Purchases
        Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::delete('purchases/{purchase}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
    });

    // Profile (any authenticated user)
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    // Admin-only system section
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');

        // Database backups
        Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('backups/{filename}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::post('backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
        Route::delete('backups/{filename}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });
});
