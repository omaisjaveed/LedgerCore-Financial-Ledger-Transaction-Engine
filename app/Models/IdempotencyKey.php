<?php

namespace App\Models;

use App\Enums\IdempotencyKeyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdempotencyKey extends Model
{
    protected $fillable = [
        'user_id',
        'operation',
        'key',
        'request_hash',
        'status',
        'ledger_transaction_id',
        'response_body',
    ];

    protected function casts(): array
    {
        return [
            'status' => IdempotencyKeyStatus::class,
            'response_body' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerTransaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class);
    }
}
