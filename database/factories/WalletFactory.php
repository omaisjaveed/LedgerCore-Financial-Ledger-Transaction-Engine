<?php

namespace Database\Factories;

use App\Enums\CurrencyCode;
use App\Enums\WalletStatus;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wallet>
 */
class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'currency' => CurrencyCode::PKR,
            'status' => WalletStatus::Active,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Wallet $wallet): void {
            if (! isset($wallet->getAttributes()['balance_minor'])) {
                $wallet->balance_minor = 0;
            }
        });
    }

    public function withBalance(int $balanceMinor): static
    {
        return $this->afterMaking(function (Wallet $wallet) use ($balanceMinor): void {
            $wallet->balance_minor = $balanceMinor;
        });
    }

    public function suspended(): static
    {
        return $this->state(fn () => [
            'status' => WalletStatus::Suspended,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => WalletStatus::Closed,
        ]);
    }
}
