<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ledger\ReverseTransactionRequest;
use App\Http\Resources\LedgerTransactionResource;
use App\Models\LedgerTransaction;
use App\Services\Ledger\ReverseLedgerTransactionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TransactionReversalController extends Controller
{
    public function store(
        ReverseTransactionRequest $request,
        LedgerTransaction $ledgerTransaction,
        ReverseLedgerTransactionService $reversals,
    ): JsonResponse {
        $this->authorize('reverse', $ledgerTransaction);

        $validated = $request->validated();

        try {
            $reversal = $reversals->handle(
                actor: $request->user(),
                original: $ledgerTransaction,
                reason: $validated['reason'] ?? null,
                reference: $validated['reference'] ?? null,
            );
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->statusCode());
        }

        return (new LedgerTransactionResource($reversal->load(['entries', 'reverses'])))
            ->additional(['api_message' => 'Transaction reversed.'])
            ->response()
            ->setStatusCode(201);
    }
}
