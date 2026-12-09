<?php

use App\Http\Controllers\Admin\AccessLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\InventoryHistoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StockAlertController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\SalesPreviewController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:30,1')->name('login.store');
});

Route::middleware(['auth', EnsureActiveUser::class])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/products', ProductCatalogController::class)->name('products.index');
    Route::get('/products/{product}', [ProductCatalogController::class, 'show'])->name('products.show');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/{product}/entry', [InventoryController::class, 'create'])->name('inventory.entries.create');
    Route::post('/inventory/{product}/entry', [InventoryController::class, 'store'])->name('inventory.entries.store');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::get('/customers/{customer}/status', [CustomerController::class, 'confirmStatus'])->name('customers.status.confirm');
    Route::patch('/customers/{customer}/status', [CustomerController::class, 'changeStatus'])->name('customers.status');

    Route::prefix('admin')->name('admin.')->middleware('can:access-administration')->group(function (): void {
        Route::get('/inventory/movements', InventoryHistoryController::class)->name('inventory.movements.index');
        Route::get('/inventory/{product}/adjustment', [InventoryController::class, 'create'])->name('inventory.adjustments.create');
        Route::post('/inventory/{product}/adjustment', [InventoryController::class, 'store'])->name('inventory.adjustments.store');
        Route::get('/inventory/alerts', [StockAlertController::class, 'index'])->name('inventory.alerts.index');
        Route::get('/inventory/alerts/{product}', [StockAlertController::class, 'edit'])->name('inventory.alerts.edit');
        Route::patch('/inventory/alerts/{product}', [StockAlertController::class, 'update'])->name('inventory.alerts.update');
        Route::get('/products', ProductCatalogController::class)->name('products.index');
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::get('/products/{product}/status', [ProductController::class, 'confirmStatus'])->name('products.status.confirm');
        Route::patch('/products/{product}/status', [ProductController::class, 'changeStatus'])->name('products.status');
        Route::get('/products/{product}/delete', [ProductController::class, 'confirmDeletion'])->name('products.delete.confirm');
        Route::resource('employees', EmployeeController::class)->except('show');
        Route::get('/employees/{employee}/status', [EmployeeController::class, 'confirmStatus'])->name('employees.status.confirm');
        Route::patch('/employees/{employee}/status', [EmployeeController::class, 'changeStatus'])->name('employees.status');
        Route::get('/employees/{employee}/credentials', [EmployeeController::class, 'editCredentials'])->name('employees.credentials.edit');
        Route::patch('/employees/{employee}/credentials', [EmployeeController::class, 'changeCredentials'])->name('employees.credentials');
        Route::get('/employees/{employee}/delete', [EmployeeController::class, 'confirmDeletion'])->name('employees.delete.confirm');
        Route::get('/access-log', AccessLogController::class)->name('access-log.index');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::resource('categories', CategoryController::class)->except('show');
        Route::get('/categories/{category}/status', [CategoryController::class, 'confirmStatus'])->name('categories.status.confirm');
        Route::patch('/categories/{category}/status', [CategoryController::class, 'changeStatus'])->name('categories.status');
        Route::get('/categories/{category}/delete', [CategoryController::class, 'confirmDeletion'])->name('categories.delete.confirm');
    });

    Route::middleware('can:preview-metis')->group(function (): void {
        Route::view('/sales', 'sales.index')->name('sales.index');
        Route::get('/sales/create', SalesPreviewController::class)->name('sales.create');
        Route::view('/orders', 'orders.index')->name('orders.index');
        Route::view('/orders/create', 'orders.create', ['special' => false])->name('orders.create');
        Route::view('/orders/special/create', 'orders.create', ['special' => true])->name('orders.special.create');

        Route::prefix('admin')->name('admin.')->middleware('can:access-administration')->group(function (): void {
            Route::view('/reports/daily', 'admin.reports.index', ['report' => 'daily'])->name('reports.daily');
            Route::view('/reports/monthly', 'admin.reports.index', ['report' => 'monthly'])->name('reports.monthly');
            Route::view('/reports/rotation', 'admin.reports.index', ['report' => 'rotation'])->name('reports.rotation');
        });
    });
});
