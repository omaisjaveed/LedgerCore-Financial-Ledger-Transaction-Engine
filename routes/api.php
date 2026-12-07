<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LedgerEntryController;
use App\Http\Controllers\Api\ReconciliationController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransactionReversalController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function (): void {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    Route::get('wallets', [WalletController::class, 'index']);
    Route::post('wallets', [WalletController::class, 'store']);
    Route::get('wallets/{wallet}', [WalletController::class, 'show']);
    Route::get('wallets/{wallet}/balance', [WalletController::class, 'balance']);
    Route::patch('wallets/{wallet}/status', [WalletController::class, 'updateStatus']);

    Route::middleware('throttle:transfers')->group(function (): void {
        Route::post('transfers', [TransferController::class, 'store']);
    });

    Route::get('transactions', [TransactionController::class, 'index']);
    Route::get('transactions/{ledgerTransaction}', [TransactionController::class, 'show']);
    Route::post('transactions/{ledgerTransaction}/reverse', [TransactionReversalController::class, 'store']);
    Route::get('transactions/{ledgerTransaction}/entries', [LedgerEntryController::class, 'index']);
    Route::get('ledger-entries/{ledgerEntry}', [LedgerEntryController::class, 'show']);

    Route::get('reconciliations', [ReconciliationController::class, 'index']);
    Route::post('reconciliations', [ReconciliationController::class, 'store']);
    Route::get('reconciliations/{reconciliationRun}', [ReconciliationController::class, 'show']);
});
