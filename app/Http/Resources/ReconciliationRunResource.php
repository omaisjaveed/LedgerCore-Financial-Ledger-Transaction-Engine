<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\WithApiEnvelope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReconciliationRunResource extends JsonResource
{
    use WithApiEnvelope;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'wallets_checked' => $this->wallets_checked,
            'journals_checked' => $this->journals_checked,
            'findings_count' => $this->findings_count,
            'summary' => $this->summary,
            'triggered_by_user_id' => $this->triggered_by_user_id,
            'findings' => ReconciliationFindingResource::collection($this->whenLoaded('findings')),
        ];
    }
}
