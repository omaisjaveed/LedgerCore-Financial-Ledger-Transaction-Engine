<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LedgerEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerEntryController extends Controller
{
    public function index(Request $request): View
    {
        $entries = LedgerEntry::query()
            ->with(['transaction', 'account.wallet.user'])
            ->when($request->string('direction')->toString(), fn ($q, $direction) => $q->where('direction', $direction))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.ledger-entries.index', compact('entries'));
    }
}
