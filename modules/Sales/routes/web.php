<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\CashSaleController;
use Modules\Sales\Http\Controllers\CreditNoteController;
use Modules\Sales\Http\Controllers\CustomerController;
use Modules\Sales\Http\Controllers\DeliveryNoteController;
use Modules\Sales\Http\Controllers\InvoiceController;
use Modules\Sales\Http\Controllers\InvoiceTemplateController;
use Modules\Sales\Http\Controllers\RecurringInvoiceController;
use Modules\Sales\Http\Controllers\SalesDashboardController;
use Modules\Sales\Http\Controllers\SalesOrderController;
use Modules\Sales\Http\Controllers\SalesQuoteController;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'tenant', 'tenant.active', 'feature:sales'])
    ->group(function (): void {
        Route::get('/sales/dashboard', [SalesDashboardController::class, 'index'])
            ->middleware('can:sales.orders.view')
            ->name('sales.dashboard');

        // Customers
        Route::get('/customers', [CustomerController::class, 'index'])
            ->middleware('can:sales.customers.view')
            ->name('customers.index');
        Route::get('/customers/data', [CustomerController::class, 'data'])
            ->middleware('can:sales.customers.view')
            ->name('customers.data');
        Route::post('/customers', [CustomerController::class, 'store'])
            ->middleware('can:sales.customers.create')
            ->name('customers.store');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])
            ->middleware('can:sales.customers.create')
            ->name('customers.update');
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])
            ->middleware('can:sales.customers.create')
            ->name('customers.destroy');

        // Sales Quotes
        Route::get('/sales/quotes', [SalesQuoteController::class, 'index'])
            ->middleware('can:sales.orders.view')
            ->name('sales.quotes.index');
        Route::get('/sales/quotes/data', [SalesQuoteController::class, 'data'])
            ->middleware('can:sales.orders.view')
            ->name('sales.quotes.data');
        Route::post('/sales/quotes', [SalesQuoteController::class, 'store'])
            ->middleware('can:sales.orders.create')
            ->name('sales.quotes.store');
        Route::post('/sales/quotes/{id}/convert', [SalesQuoteController::class, 'convertToOrder'])
            ->middleware('can:sales.orders.create')
            ->name('sales.quotes.convert');
        Route::delete('/sales/quotes/{id}', [SalesQuoteController::class, 'destroy'])
            ->middleware('can:sales.orders.create')
            ->name('sales.quotes.destroy');

        // Sales Orders
        Route::get('/orders', [SalesOrderController::class, 'index'])
            ->middleware('can:sales.orders.view')
            ->name('orders.index');
        Route::get('/orders/data', [SalesOrderController::class, 'data'])
            ->middleware('can:sales.orders.view')
            ->name('orders.data');
        Route::post('/orders', [SalesOrderController::class, 'store'])
            ->middleware('can:sales.orders.create')
            ->name('orders.store');
        Route::get('/orders/{id}', [SalesOrderController::class, 'show'])
            ->middleware('can:sales.orders.view')
            ->name('orders.show');
        Route::post('/orders/{id}/confirm', [SalesOrderController::class, 'confirm'])
            ->middleware('can:sales.orders.confirm')
            ->name('orders.confirm');
        Route::delete('/orders/{id}', [SalesOrderController::class, 'destroy'])
            ->middleware('can:sales.orders.create')
            ->name('orders.destroy');

        // Invoices
        Route::get('/invoices', [InvoiceController::class, 'index'])
            ->middleware('can:sales.invoices.view')
            ->name('invoices.index');
        Route::get('/invoices/data', [InvoiceController::class, 'data'])
            ->middleware('can:sales.invoices.view')
            ->name('invoices.data');
        Route::post('/invoices', [InvoiceController::class, 'store'])
            ->middleware('can:sales.invoices.create')
            ->name('invoices.store');
        Route::post('/orders/{orderId}/to-invoice', [InvoiceController::class, 'createFromOrder'])
            ->middleware('can:sales.invoices.create')
            ->name('invoices.from-order');
        Route::get('/invoices/{id}', [InvoiceController::class, 'show'])
            ->middleware('can:sales.invoices.view')
            ->name('invoices.show');
        Route::get('/invoices/{id}/print', [InvoiceController::class, 'print'])
            ->middleware('can:sales.invoices.view')
            ->name('invoices.print');
        Route::post('/invoices/{id}/issue', [InvoiceController::class, 'issue'])
            ->middleware('can:sales.invoices.issue')
            ->name('invoices.issue');
        Route::post('/invoices/{id}/cancel', [InvoiceController::class, 'cancel'])
            ->middleware('can:sales.invoices.issue')
            ->name('invoices.cancel');
        Route::delete('/invoices/{id}', [InvoiceController::class, 'destroy'])
            ->middleware('can:sales.invoices.create')
            ->name('invoices.destroy');

        // Recurring Invoices
        Route::get('/sales/recurring-invoices', [RecurringInvoiceController::class, 'index'])
            ->middleware('can:sales.invoices.view')
            ->name('sales.recurring.index');
        Route::get('/sales/recurring-invoices/data', [RecurringInvoiceController::class, 'data'])
            ->middleware('can:sales.invoices.view')
            ->name('sales.recurring.data');
        Route::post('/sales/recurring-invoices', [RecurringInvoiceController::class, 'store'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.recurring.store');
        Route::post('/sales/recurring-invoices/{id}/toggle', [RecurringInvoiceController::class, 'toggleStatus'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.recurring.toggle');
        Route::post('/sales/recurring-invoices/{id}/generate', [RecurringInvoiceController::class, 'generateNow'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.recurring.generate');
        Route::delete('/sales/recurring-invoices/{id}', [RecurringInvoiceController::class, 'destroy'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.recurring.destroy');

        // Invoice Templates
        Route::get('/sales/invoice-templates', [InvoiceTemplateController::class, 'index'])
            ->middleware('can:sales.invoices.view')
            ->name('sales.templates.index');
        Route::post('/sales/invoice-templates', [InvoiceTemplateController::class, 'store'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.templates.store');
        Route::post('/sales/invoice-templates/{id}/default', [InvoiceTemplateController::class, 'setDefault'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.templates.default');
        Route::delete('/sales/invoice-templates/{id}', [InvoiceTemplateController::class, 'destroy'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.templates.destroy');

        // Credit Notes
        Route::get('/sales/credit-notes', [CreditNoteController::class, 'index'])
            ->middleware('can:sales.invoices.view')
            ->name('sales.credit-notes.index');
        Route::get('/sales/credit-notes/data', [CreditNoteController::class, 'data'])
            ->middleware('can:sales.invoices.view')
            ->name('sales.credit-notes.data');
        Route::post('/sales/credit-notes', [CreditNoteController::class, 'store'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.credit-notes.store');
        Route::post('/sales/credit-notes/{id}/apply', [CreditNoteController::class, 'apply'])
            ->middleware('can:sales.invoices.issue')
            ->name('sales.credit-notes.apply');
        Route::delete('/sales/credit-notes/{id}', [CreditNoteController::class, 'destroy'])
            ->middleware('can:sales.invoices.create')
            ->name('sales.credit-notes.destroy');

        // Cash Sales
        Route::get('/sales/cash-sales', [CashSaleController::class, 'index'])
            ->middleware('can:sales.orders.view')
            ->name('sales.cash-sales.index');
        Route::get('/sales/cash-sales/data', [CashSaleController::class, 'data'])
            ->middleware('can:sales.orders.view')
            ->name('sales.cash-sales.data');
        Route::post('/sales/cash-sales', [CashSaleController::class, 'store'])
            ->middleware('can:sales.orders.create')
            ->name('sales.cash-sales.store');
        Route::post('/sales/cash-sales/{id}/void', [CashSaleController::class, 'void'])
            ->middleware('can:sales.orders.create')
            ->name('sales.cash-sales.void');
        Route::delete('/sales/cash-sales/{id}', [CashSaleController::class, 'destroy'])
            ->middleware('can:sales.orders.create')
            ->name('sales.cash-sales.destroy');

        // Delivery Notes
        Route::get('/sales/delivery-notes', [DeliveryNoteController::class, 'index'])
            ->middleware('can:sales.orders.view')
            ->name('sales.delivery-notes.index');
        Route::get('/sales/delivery-notes/data', [DeliveryNoteController::class, 'data'])
            ->middleware('can:sales.orders.view')
            ->name('sales.delivery-notes.data');
        Route::post('/sales/delivery-notes', [DeliveryNoteController::class, 'store'])
            ->middleware('can:sales.orders.create')
            ->name('sales.delivery-notes.store');
        Route::post('/sales/delivery-notes/{id}/status', [DeliveryNoteController::class, 'updateStatus'])
            ->middleware('can:sales.orders.create')
            ->name('sales.delivery-notes.status');
        Route::delete('/sales/delivery-notes/{id}', [DeliveryNoteController::class, 'destroy'])
            ->middleware('can:sales.orders.create')
            ->name('sales.delivery-notes.destroy');
    });
