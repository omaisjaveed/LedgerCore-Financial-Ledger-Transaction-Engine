<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LedgerTransaction;
use Illuminate\View\View;

class ReversalController extends Controller
{
    public function index(): View
    {
        $reversals = LedgerTransaction::query()
            ->whereNotNull('reverses_ledger_transaction_id')
            ->with(['reverses', 'entries'])
            ->latest('id')
            ->paginate(20);

        return view('admin.reversals.index', compact('reversals'));
    }
}
