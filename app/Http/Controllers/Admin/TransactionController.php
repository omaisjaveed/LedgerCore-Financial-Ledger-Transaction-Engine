<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LedgerTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $transactions = LedgerTransaction::query()
            ->with('reversal')
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->when($request->boolean('reversals_only'), fn ($q) => $q->whereNotNull('reverses_ledger_transaction_id'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.transactions.index', compact('transactions'));
    }

    public function show(LedgerTransaction $ledgerTransaction): View
    {
        $ledgerTransaction->load(['entries.account.wallet.user', 'reversal', 'reverses']);

        return view('admin.transactions.show', [
            'transaction' => $ledgerTransaction,
        ]);
    }
}
