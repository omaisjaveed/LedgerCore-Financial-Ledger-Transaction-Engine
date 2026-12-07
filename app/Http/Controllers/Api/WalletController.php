<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wallets\StoreWalletRequest;
use App\Http\Requests\Wallets\UpdateWalletStatusRequest;
use App\Http\Resources\WalletResource;
use App\Models\Wallet;
use App\Services\Wallets\ChangeWalletStatusService;
use App\Services\Wallets\CreateWalletService;
use App\Services\Wallets\WalletQueryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WalletController extends Controller
{
    public function index(Request $request, WalletQueryService $wallets): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Wallet::class);

        return WalletResource::envelopeCollection(
            $wallets->listForUser($request->user()),
            'Wallets retrieved.',
        );
    }

    public function store(StoreWalletRequest $request, CreateWalletService $createWallet): JsonResponse
    {
        $this->authorize('create', Wallet::class);

        try {
            $wallet = $createWallet->handle($request->user(), $request->currency());
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->statusCode());
        }

        return (new WalletResource($wallet))
            ->additional(['api_message' => 'Wallet created.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Wallet $wallet, WalletQueryService $wallets): WalletResource|JsonResponse
    {
        $this->authorize('view', $wallet);

        try {
            $owned = $wallets->getOwnedWallet($request->user(), $wallet->id);
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->statusCode());
        }

        return (new WalletResource($owned))
            ->additional(['api_message' => 'Wallet details.']);
    }

    public function balance(Request $request, Wallet $wallet, WalletQueryService $wallets): JsonResponse
    {
        $this->authorize('view', $wallet);

        try {
            $balance = $wallets->getBalance($request->user(), $wallet->id);
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->statusCode());
        }

        return response()->json([
            'success' => true,
            'message' => 'Wallet balance.',
            'data' => [
                'wallet_id' => $wallet->id,
                'currency' => $balance->currency->value,
                'balance_minor' => $balance->amountMinor,
                'balance_major' => $balance->formatMajor(),
            ],
        ]);
    }

    public function updateStatus(
        UpdateWalletStatusRequest $request,
        Wallet $wallet,
        ChangeWalletStatusService $changeStatus,
    ): WalletResource|JsonResponse {
        $this->authorize('update', $wallet);

        try {
            $updated = $changeStatus->handle($request->user(), $wallet, $request->status());
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), $exception->statusCode());
        }

        return (new WalletResource($updated))
            ->additional(['api_message' => 'Wallet status updated.']);
    }
}
