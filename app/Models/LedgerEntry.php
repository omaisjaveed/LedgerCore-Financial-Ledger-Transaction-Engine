<?php

namespace App\Models;

use App\Enums\CurrencyCode;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LedgerEntry extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'ledger_transaction_id',
        'ledger_account_id',
        'direction',
        'amount_minor',
        'currency',
        'description',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'direction' => LedgerEntryDirection::class,
            'amount_minor' => 'integer',
            'currency' => CurrencyCode::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Ledger entries are immutable and cannot be updated.');
        });

        static::deleting(function (self $entry): void {
            $status = $entry->transaction?->status;

            if ($status === LedgerTransactionStatus::Posted) {
                throw new LogicException('Posted ledger entries cannot be deleted.');
            }
        });
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class, 'ledger_transaction_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }
}
