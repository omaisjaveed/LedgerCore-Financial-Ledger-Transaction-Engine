<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerAccountController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = LedgerAccount::query()
            ->with(['wallet.user'])
            ->when($request->string('type')->toString(), fn ($q, $type) => $q->where('type', $type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.ledger-accounts.index', compact('accounts'));
    }

    public function show(LedgerAccount $ledgerAccount): View
    {
        $ledgerAccount->load(['wallet.user']);

        $entries = $ledgerAccount->entries()
            ->with('transaction')
            ->latest('id')
            ->paginate(25);

        return view('admin.ledger-accounts.show', [
            'account' => $ledgerAccount,
            'entries' => $entries,
        ]);
    }
}
