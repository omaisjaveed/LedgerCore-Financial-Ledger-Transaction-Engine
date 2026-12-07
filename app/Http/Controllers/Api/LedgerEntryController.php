<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LedgerEntryResource;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LedgerEntryController extends Controller
{
    public function index(Request $request, LedgerTransaction $ledgerTransaction): AnonymousResourceCollection
    {
        $this->authorize('view', $ledgerTransaction);

        $entries = $ledgerTransaction->entries()
            ->with('account')
            ->orderBy('id')
            ->paginate(50);

        return LedgerEntryResource::envelopeCollection($entries, 'Ledger entries.');
    }

    public function show(Request $request, LedgerEntry $ledgerEntry): LedgerEntryResource
    {
        $ledgerEntry->loadMissing('transaction', 'account');
        $this->authorize('view', $ledgerEntry->transaction);

        return (new LedgerEntryResource($ledgerEntry))
            ->additional(['api_message' => 'Ledger entry details.']);
    }
}
