<?php

namespace Database\Factories;

use App\Enums\CurrencyCode;
use App\Enums\LedgerTransactionStatus;
use App\Models\LedgerTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LedgerTransaction>
 */
class LedgerTransactionFactory extends Factory
{
    protected $model = LedgerTransaction::class;

    public function definition(): array
    {
        return [
            'reference' => 'TXN-'.Str::upper(Str::random(16)),
            'status' => LedgerTransactionStatus::Pending,
            'currency' => CurrencyCode::PKR,
            'description' => fake()->sentence(),
            'metadata' => null,
            'posted_at' => null,
        ];
    }

    public function posted(): static
    {
        return $this->state(fn () => [
            'status' => LedgerTransactionStatus::Posted,
            'posted_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => LedgerTransactionStatus::Failed,
            'posted_at' => null,
        ]);
    }
}
