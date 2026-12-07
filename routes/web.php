<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LedgerAccountController;
use App\Http\Controllers\Admin\LedgerEntryController;
use App\Http\Controllers\Admin\ReconciliationController;
use App\Http\Controllers\Admin\ReversalController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');

        Route::get('wallets', [WalletController::class, 'index'])->name('wallets.index');
        Route::get('wallets/{wallet}', [WalletController::class, 'show'])->name('wallets.show');

        Route::get('ledger-accounts', [LedgerAccountController::class, 'index'])->name('ledger-accounts.index');
        Route::get('ledger-accounts/{ledgerAccount}', [LedgerAccountController::class, 'show'])->name('ledger-accounts.show');

        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/{ledgerTransaction}', [TransactionController::class, 'show'])->name('transactions.show');

        Route::get('ledger-entries', [LedgerEntryController::class, 'index'])->name('ledger-entries.index');

        Route::get('reversals', [ReversalController::class, 'index'])->name('reversals.index');

        Route::get('reconciliations', [ReconciliationController::class, 'index'])->name('reconciliations.index');
        Route::post('reconciliations', [ReconciliationController::class, 'store'])->name('reconciliations.store');
        Route::get('reconciliations/{reconciliationRun}', [ReconciliationController::class, 'show'])->name('reconciliations.show');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
