<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\WithApiEnvelope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerTransactionResource extends JsonResource
{
    use WithApiEnvelope;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'currency' => $this->currency->value,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'posted_at' => $this->posted_at?->toIso8601String(),
            'is_reversal' => $this->isReversal(),
            'reverses_ledger_transaction_id' => $this->reverses_ledger_transaction_id,
            'is_reversed' => $this->relationLoaded('reversal')
                ? $this->reversal !== null
                : $this->isReversed(),
            'entries' => $this->whenLoaded('entries', function () {
                return $this->entries->map(fn ($entry) => [
                    'id' => $entry->id,
                    'ledger_account_id' => $entry->ledger_account_id,
                    'direction' => $entry->direction->value,
                    'amount_minor' => $entry->amount_minor,
                    'currency' => $entry->currency->value,
                    'description' => $entry->description,
                ]);
            }),
        ];
    }
}
