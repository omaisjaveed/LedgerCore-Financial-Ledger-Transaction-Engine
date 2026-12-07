<?php

namespace App\Models;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerAccountType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id',
        'code',
        'name',
        'type',
        'currency',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerAccountType::class,
            'currency' => CurrencyCode::class,
            'status' => LedgerAccountStatus::class,
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
