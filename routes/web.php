<?php

use App\Http\Controllers\Admin\AccessLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\InventoryHistoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StockAlertController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CommercialDocumentController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ReceiptWhatsAppController;
use App\Http\Controllers\SaleController;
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
    Route::get('/products/{product}/image/{filename}', [ProductCatalogController::class, 'image'])
        ->where('filename', '[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)')->name('products.image');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/{product}/entry', [InventoryController::class, 'create'])->name('inventory.entries.create');
    Route::post('/inventory/{product}/entry', [InventoryController::class, 'store'])->name('inventory.entries.store');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::get('/customers/{customer}/history', [CustomerController::class, 'history'])->name('customers.history');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::get('/customers/{customer}/status', [CustomerController::class, 'confirmStatus'])->name('customers.status.confirm');
    Route::patch('/customers/{customer}/status', [CustomerController::class, 'changeStatus'])->name('customers.status');
    Route::get('/customers/{customer}/delete', [CustomerController::class, 'confirmDeletion'])->name('customers.delete.confirm');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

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
        Route::get('/categories/{category}/image/{filename}', [CategoryController::class, 'image'])
            ->where('filename', '[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)')->name('categories.image');
        Route::get('/categories/{category}/status', [CategoryController::class, 'confirmStatus'])->name('categories.status.confirm');
        Route::patch('/categories/{category}/status', [CategoryController::class, 'changeStatus'])->name('categories.status');
        Route::get('/categories/{category}/delete', [CategoryController::class, 'confirmDeletion'])->name('categories.delete.confirm');
        Route::get('/reports/daily', [ReportController::class, 'show'])->defaults('report', 'daily')->name('reports.daily');
        Route::get('/reports/monthly', [ReportController::class, 'show'])->defaults('report', 'monthly')->name('reports.monthly');
        Route::get('/reports/rotation', [ReportController::class, 'show'])->defaults('report', 'rotation')->name('reports.rotation');
        Route::post('/reports/{report}/pdf', [ReportController::class, 'export'])->whereIn('report', ['daily', 'monthly', 'rotation'])->name('reports.export');
    });

    Route::middleware('can:access-sales')->group(function (): void {
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->whereNumber('sale')->name('sales.show');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}/cancel', [SaleController::class, 'confirmCancellation'])->whereNumber('sale')->name('sales.cancel.confirm');
        Route::patch('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->whereNumber('sale')->name('sales.cancel');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::get('/orders/special/create', [OrderController::class, 'create'])->name('orders.special.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/special', [OrderController::class, 'store'])->name('orders.special.store');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->whereNumber('order')->name('orders.update');
        Route::patch('/orders/{order}/deliver', [OrderController::class, 'deliver'])->whereNumber('order')->name('orders.deliver');
        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::get('/transactions/{transaction}/receipt.pdf', [CommercialDocumentController::class, 'receipt'])
            ->whereNumber('transaction')->name('transactions.receipt');
        Route::get('/transactions/{transaction}/receipt/whatsapp', [ReceiptWhatsAppController::class, 'create'])
            ->whereNumber('transaction')->name('transactions.whatsapp.create');
        Route::post('/transactions/{transaction}/receipt/whatsapp', [ReceiptWhatsAppController::class, 'store'])
            ->whereNumber('transaction')->name('transactions.whatsapp.store');
        Route::get('/orders/{order}/versions/{version}/order.pdf', [CommercialDocumentController::class, 'purchaseOrder'])
            ->whereNumber(['order', 'version'])->name('orders.documents.show');
    });

});
