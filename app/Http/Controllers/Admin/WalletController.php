<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $wallets = Wallet::query()
            ->with(['user', 'ledgerAccount'])
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.wallets.index', compact('wallets'));
    }

    public function show(Wallet $wallet): View
    {
        $wallet->load(['user', 'ledgerAccount']);

        return view('admin.wallets.show', compact('wallet'));
    }
}
