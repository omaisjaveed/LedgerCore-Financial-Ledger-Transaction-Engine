<?php

namespace App\Models;

use App\Enums\CurrencyCode;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class LedgerTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference',
        'status',
        'currency',
        'description',
        'metadata',
        'posted_at',
        'reverses_ledger_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => LedgerTransactionStatus::class,
            'currency' => CurrencyCode::class,
            'metadata' => 'array',
            'posted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $transaction): void {
            $originalStatus = $transaction->getOriginal('status');
            $wasPosted = $originalStatus === LedgerTransactionStatus::Posted
                || $originalStatus === LedgerTransactionStatus::Posted->value;

            if (! $wasPosted) {
                return;
            }

            foreach (['reference', 'currency', 'description', 'metadata', 'reverses_ledger_transaction_id'] as $attribute) {
                if ($transaction->isDirty($attribute)) {
                    throw new LogicException('Posted ledger transaction financial fields are immutable.');
                }
            }
        });
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_ledger_transaction_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_ledger_transaction_id');
    }

    public function isReversed(): bool
    {
        return $this->relationLoaded('reversal')
            ? $this->reversal !== null
            : $this->reversal()->exists();
    }

    public function isReversal(): bool
    {
        return $this->reverses_ledger_transaction_id !== null;
    }

    public function totalDebitsMinor(): int
    {
        return (int) $this->entries
            ->where('direction', LedgerEntryDirection::Debit)
            ->sum('amount_minor');
    }

    public function totalCreditsMinor(): int
    {
        return (int) $this->entries
            ->where('direction', LedgerEntryDirection::Credit)
            ->sum('amount_minor');
    }

    public function isBalanced(): bool
    {
        return $this->entries->isNotEmpty()
            && $this->totalDebitsMinor() === $this->totalCreditsMinor();
    }

    public function hasSingleCurrency(): bool
    {
        $currencies = $this->entries
            ->map(fn (LedgerEntry $entry) => $entry->currency instanceof CurrencyCode
                ? $entry->currency->value
                : (string) $entry->currency)
            ->unique()
            ->values();

        return $currencies->count() === 1
            && $currencies->first() === $this->currency->value;
    }
}
