<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\WithApiEnvelope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerEntryResource extends JsonResource
{
    use WithApiEnvelope;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ledger_transaction_id' => $this->ledger_transaction_id,
            'ledger_account_id' => $this->ledger_account_id,
            'direction' => $this->direction->value,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency->value,
            'description' => $this->description,
            'created_at' => $this->created_at?->toIso8601String(),
            'account' => $this->whenLoaded('account', fn () => [
                'id' => $this->account->id,
                'code' => $this->account->code,
                'name' => $this->account->name,
                'type' => $this->account->type->value,
                'wallet_id' => $this->account->wallet_id,
            ]),
        ];
    }
}
