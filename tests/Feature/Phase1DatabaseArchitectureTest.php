<?php

namespace Tests\Feature;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountType;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use App\Enums\WalletStatus;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Phase1DatabaseArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_wallet_and_ledger_account_relationships(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()
            ->for($user)
            ->withBalance(1000000)
            ->create([
                'currency' => CurrencyCode::PKR,
                'status' => WalletStatus::Active,
            ]);
        $account = LedgerAccount::factory()->forWallet($wallet)->create();

        $this->assertTrue($user->wallets->contains($wallet));
        $this->assertTrue($wallet->ledgerAccount->is($account));
        $this->assertTrue($account->wallet->is($wallet));
        $this->assertSame(LedgerAccountType::Liability, $account->type);
    }

    public function test_wallet_user_currency_combination_is_unique(): void
    {
        $user = User::factory()->create();

        Wallet::factory()->for($user)->create(['currency' => CurrencyCode::PKR]);

        $this->expectException(QueryException::class);

        Wallet::factory()->for($user)->create(['currency' => CurrencyCode::PKR]);
    }

    public function test_ledger_transaction_reference_is_unique(): void
    {
        LedgerTransaction::factory()->create(['reference' => 'TXN-UNIQUE-1']);

        $this->expectException(QueryException::class);

        LedgerTransaction::factory()->create(['reference' => 'TXN-UNIQUE-1']);
    }

    public function test_posted_balanced_transfer_journal(): void
    {
        $sender = Wallet::factory()->withBalance(1000000)->create();
        $receiver = Wallet::factory()->withBalance(500000)->create();
        $senderAccount = LedgerAccount::factory()->forWallet($sender)->create();
        $receiverAccount = LedgerAccount::factory()->forWallet($receiver)->create();

        $transaction = LedgerTransaction::factory()->posted()->create([
            'reference' => 'TXN-TRANSFER-DEMO',
            'currency' => CurrencyCode::PKR,
            'description' => 'Balanced transfer',
        ]);

        LedgerEntry::factory()->for($transaction, 'transaction')->for($senderAccount, 'account')->debit(300000)->create([
            'currency' => CurrencyCode::PKR,
        ]);
        LedgerEntry::factory()->for($transaction, 'transaction')->for($receiverAccount, 'account')->credit(300000)->create([
            'currency' => CurrencyCode::PKR,
        ]);

        $transaction->load('entries');

        $this->assertCount(2, $transaction->entries);
        $this->assertTrue($transaction->isBalanced());
        $this->assertTrue($transaction->hasSingleCurrency());
        $this->assertSame(300000, $transaction->totalDebitsMinor());
        $this->assertSame(300000, $transaction->totalCreditsMinor());
        $this->assertSame(LedgerTransactionStatus::Posted, $transaction->status);
    }

    public function test_unbalanced_journal_is_detectable(): void
    {
        $accountA = LedgerAccount::factory()->create();
        $accountB = LedgerAccount::factory()->create();

        $transaction = LedgerTransaction::factory()->create([
            'currency' => CurrencyCode::PKR,
        ]);

        LedgerEntry::factory()->for($transaction, 'transaction')->for($accountA, 'account')->debit(300000)->create();
        LedgerEntry::factory()->for($transaction, 'transaction')->for($accountB, 'account')->credit(200000)->create();

        $transaction->load('entries');

        $this->assertFalse($transaction->isBalanced());
    }

    public function test_mixed_currency_entries_are_detectable(): void
    {
        $accountA = LedgerAccount::factory()->create(['currency' => CurrencyCode::PKR]);
        $accountB = LedgerAccount::factory()->create(['currency' => CurrencyCode::USD]);

        $transaction = LedgerTransaction::factory()->create([
            'currency' => CurrencyCode::PKR,
        ]);

        LedgerEntry::factory()->for($transaction, 'transaction')->for($accountA, 'account')->debit(100)->create([
            'currency' => CurrencyCode::PKR,
        ]);
        LedgerEntry::factory()->for($transaction, 'transaction')->for($accountB, 'account')->credit(100)->create([
            'currency' => CurrencyCode::USD,
        ]);

        $transaction->load('entries');

        $this->assertFalse($transaction->hasSingleCurrency());
    }

    public function test_ledger_entries_cannot_be_updated(): void
    {
        $entry = LedgerEntry::factory()->create([
            'amount_minor' => 1000,
        ]);

        $this->expectException(LogicException::class);

        $entry->update(['amount_minor' => 2000]);
    }

    public function test_posted_ledger_entries_cannot_be_deleted(): void
    {
        $transaction = LedgerTransaction::factory()->posted()->create();
        $entry = LedgerEntry::factory()->for($transaction, 'transaction')->create();

        $this->expectException(LogicException::class);

        $entry->delete();
    }

    public function test_money_is_stored_as_integer_minor_units(): void
    {
        $wallet = Wallet::factory()->withBalance(700000)->create();

        $this->assertIsInt($wallet->fresh()->balance_minor);
        $this->assertSame('7000.00', $wallet->balance()->formatMajor());
    }
}
