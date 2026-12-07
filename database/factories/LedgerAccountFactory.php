<?php

namespace Database\Factories;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerAccountType;
use App\Models\LedgerAccount;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LedgerAccount>
 */
class LedgerAccountFactory extends Factory
{
    protected $model = LedgerAccount::class;

    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'code' => 'WALLET-'.Str::upper(Str::random(12)),
            'name' => fake()->words(3, true).' Wallet Account',
            'type' => LedgerAccountType::Liability,
            'currency' => CurrencyCode::PKR,
            'status' => LedgerAccountStatus::Active,
        ];
    }

    public function forWallet(Wallet $wallet): static
    {
        return $this->state(fn () => [
            'wallet_id' => $wallet->id,
            'currency' => $wallet->currency,
            'name' => "Wallet {$wallet->id} Liability Account",
            'code' => 'WALLET-'.$wallet->id.'-'.$wallet->currency->value,
        ]);
    }
}
