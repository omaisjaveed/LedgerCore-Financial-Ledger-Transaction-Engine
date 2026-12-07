<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\WithApiEnvelope;
use App\Services\Transfers\TransferResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TransferResult
 */
class TransferResource extends JsonResource
{
    use WithApiEnvelope;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TransferResult $result */
        $result = $this->resource;

        return [
            'reference' => $result->reference(),
            'status' => $result->ledgerTransaction->status->value,
            'currency' => $result->ledgerTransaction->currency->value,
            'amount_minor' => $result->ledgerTransaction->metadata['amount_minor'] ?? null,
            'description' => $result->ledgerTransaction->description,
            'posted_at' => $result->ledgerTransaction->posted_at?->toIso8601String(),
            'replayed' => $result->replayed,
            'from_wallet' => [
                'id' => $result->fromWallet->id,
                'balance_minor' => $result->fromWallet->balance_minor,
                'balance_major' => $result->fromWallet->balance()->formatMajor(),
            ],
            'to_wallet' => [
                'id' => $result->toWallet->id,
                'balance_minor' => $result->toWallet->balance_minor,
                'balance_major' => $result->toWallet->balance()->formatMajor(),
            ],
        ];
    }
}
