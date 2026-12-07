<?php

namespace App\Models;

use App\Enums\CurrencyCode;
use App\Enums\WalletStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Wallet extends Model
{
    use HasFactory;

    /**
     * balance_minor is intentionally omitted — balances change only via ledger posting.
     */
    protected $fillable = [
        'user_id',
        'currency',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'currency' => CurrencyCode::class,
            'balance_minor' => 'integer',
            'status' => WalletStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerAccount(): HasOne
    {
        return $this->hasOne(LedgerAccount::class);
    }

    public function balance(): Money
    {
        return Money::fromMinor($this->balance_minor, $this->currency);
    }
}
