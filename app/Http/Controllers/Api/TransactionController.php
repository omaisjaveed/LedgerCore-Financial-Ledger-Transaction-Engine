<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LedgerTransactionResource;
use App\Models\LedgerTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', LedgerTransaction::class);

        $transactions = LedgerTransaction::query()
            ->whereHas(
                'entries.account.wallet',
                fn ($q) => $q->where('user_id', $request->user()->id),
            )
            ->with(['entries', 'reversal'])
            ->latest('id')
            ->paginate(20);

        return LedgerTransactionResource::envelopeCollection(
            $transactions,
            'Transaction history.',
        );
    }

    public function show(LedgerTransaction $ledgerTransaction): LedgerTransactionResource
    {
        $this->authorize('view', $ledgerTransaction);

        $ledgerTransaction->load(['entries.account', 'reversal', 'reverses']);

        return (new LedgerTransactionResource($ledgerTransaction))
            ->additional(['api_message' => 'Transaction details.']);
    }
}
