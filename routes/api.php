<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CreditPaymentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExcelLogController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/auth/me', [AuthController::class, 'me']);
Route::post('/auth/logout', [AuthController::class, 'logout']);

Route::apiResource('users', UserController::class)->only([
    'index',
    'store',
    'show',
    'update',
    'destroy',
]);

Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
Route::get('/products/barcode/{barcode}', [ProductController::class, 'findByBarcode']);
Route::apiResource('products', ProductController::class);

Route::get('/customers/with-balance', [CustomerController::class, 'withBalance']);
Route::apiResource('customers', CustomerController::class);

Route::apiResource('credit-payments', CreditPaymentController::class)->only([
    'index',
    'store',
    'show',
]);

Route::post('/transactions/{transaction}/cancel', [TransactionController::class, 'cancel']);
Route::apiResource('transactions', TransactionController::class)->only([
    'index',
    'store',
    'show',
]);

Route::get('/reports/dashboard', [ReportController::class, 'dashboard']);
Route::get('/reports/sales', [ReportController::class, 'sales']);
Route::get('/reports/best-selling-products', [ReportController::class, 'bestSellingProducts']);

Route::get('/excel-logs', [ExcelLogController::class, 'index']);
Route::get('/excel-logs/{excelLog}', [ExcelLogController::class, 'show']);
Route::post('/exports/transactions', [ExcelLogController::class, 'exportTransactions']);
