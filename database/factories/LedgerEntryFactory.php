<?php

namespace Database\Factories;

use App\Enums\CurrencyCode;
use App\Enums\LedgerEntryDirection;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LedgerEntry>
 */
class LedgerEntryFactory extends Factory
{
    protected $model = LedgerEntry::class;

    public function definition(): array
    {
        return [
            'ledger_transaction_id' => LedgerTransaction::factory(),
            'ledger_account_id' => LedgerAccount::factory(),
            'direction' => LedgerEntryDirection::Debit,
            'amount_minor' => 10000,
            'currency' => CurrencyCode::PKR,
            'description' => null,
            'created_at' => now(),
        ];
    }

    public function debit(int $amountMinor): static
    {
        return $this->state(fn () => [
            'direction' => LedgerEntryDirection::Debit,
            'amount_minor' => $amountMinor,
        ]);
    }

    public function credit(int $amountMinor): static
    {
        return $this->state(fn () => [
            'direction' => LedgerEntryDirection::Credit,
            'amount_minor' => $amountMinor,
        ]);
    }
}
