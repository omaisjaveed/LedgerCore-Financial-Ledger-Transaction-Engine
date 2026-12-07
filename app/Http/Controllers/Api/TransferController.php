<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transfers\StoreTransferRequest;
use App\Http\Resources\TransferResource;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    public function store(StoreTransferRequest $request, TransferMoneyService $transfers): JsonResponse
    {
        $validated = $request->validated();
        $idempotencyKey = $request->headers->get('Idempotency-Key');

        try {
            $result = $transfers->handle(new TransferMoneyCommand(
                actor: $request->user(),
                fromWalletId: (int) $validated['from_wallet_id'],
                toWalletId: (int) $validated['to_wallet_id'],
                amountMinor: (int) $validated['amount_minor'],
                description: $validated['description'] ?? null,
                reference: $validated['reference'] ?? null,
                idempotencyKey: $idempotencyKey,
            ));
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->statusCode());
        }

        $status = $result->replayed ? 200 : 201;
        $message = $result->replayed ? 'Idempotent replay.' : 'Transfer completed.';

        return (new TransferResource($result))
            ->additional(['api_message' => $message])
            ->response()
            ->setStatusCode($status);
    }
}
