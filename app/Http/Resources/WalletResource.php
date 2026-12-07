<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\WithApiEnvelope;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Wallet
 */
class WalletResource extends JsonResource
{
    use WithApiEnvelope;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $balance = $this->balance();

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'currency' => $this->currency->value,
            'status' => $this->status->value,
            'balance_minor' => $balance->amountMinor,
            'balance_major' => $balance->formatMajor(),
            'ledger_account' => $this->whenLoaded('ledgerAccount', function () {
                return [
                    'id' => $this->ledgerAccount->id,
                    'code' => $this->ledgerAccount->code,
                    'name' => $this->ledgerAccount->name,
                    'type' => $this->ledgerAccount->type->value,
                    'status' => $this->ledgerAccount->status->value,
                    'currency' => $this->ledgerAccount->currency->value,
                ];
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
