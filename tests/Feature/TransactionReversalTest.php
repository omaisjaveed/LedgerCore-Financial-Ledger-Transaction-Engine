<?php

namespace Tests\Feature;

use Laravel\Sanctum\Sanctum;
use App\Enums\CurrencyCode;
use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use App\Exceptions\TransactionAlreadyReversedException;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Ledger\ReverseLedgerTransactionService;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionReversalTest extends TestCase
{
    use RefreshDatabase;

    private TransferMoneyService $transfers;

    private ReverseLedgerTransactionService $reversals;

    private CreateWalletService $wallets;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transfers = app(TransferMoneyService::class);
        $this->reversals = app(ReverseLedgerTransactionService::class);
        $this->wallets = app(CreateWalletService::class);
    }

    public function test_successful_reversal_creates_compensating_journal_and_restores_balances(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 1_000_000);
        $to = $this->fundedWallet($ahmed, 500_000);

        $transfer = $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 300_000,
            reference: 'TRF-TO-REVERSE',
        ));

        $this->assertSame(700_000, $from->fresh()->balance_minor);
        $this->assertSame(800_000, $to->fresh()->balance_minor);

        $original = $transfer->ledgerTransaction->fresh(['entries']);
        $originalEntries = $original->entries->map(fn (LedgerEntry $e) => [
            'id' => $e->id,
            'direction' => $e->direction->value,
            'amount_minor' => $e->amount_minor,
        ])->all();

        $reversal = $this->reversals->handle(
            actor: $ali,
            original: $original,
            reason: 'Customer requested refund',
            reference: 'REV-TRF-TO-REVERSE',
        );

        $this->assertSame(LedgerTransactionStatus::Posted, $reversal->status);
        $this->assertTrue($reversal->isReversal());
        $this->assertSame($original->id, $reversal->reverses_ledger_transaction_id);
        $this->assertTrue($original->fresh()->isReversed());
        $this->assertSame(1_000_000, $from->fresh()->balance_minor);
        $this->assertSame(500_000, $to->fresh()->balance_minor);

        // Original entries untouched.
        foreach ($originalEntries as $snapshot) {
            $entry = LedgerEntry::query()->findOrFail($snapshot['id']);
            $this->assertSame($snapshot['direction'], $entry->direction->value);
            $this->assertSame($snapshot['amount_minor'], $entry->amount_minor);
        }

        // Compensating lines flip directions.
        $reversal->load('entries');
        $this->assertTrue($reversal->isBalanced());
        $this->assertCount(2, $reversal->entries);

        $debitAccounts = $original->entries->where('direction', LedgerEntryDirection::Debit)->pluck('ledger_account_id');
        $creditOnReversal = $reversal->entries->where('direction', LedgerEntryDirection::Credit)->pluck('ledger_account_id');
        $this->assertEqualsCanonicalizing($debitAccounts->all(), $creditOnReversal->all());
    }

    public function test_duplicate_reversal_is_rejected(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 500_000);
        $to = $this->fundedWallet($ahmed, 0);

        $transfer = $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 100_000,
            reference: 'TRF-DUP-REV',
        ));

        $this->reversals->handle($ali, $transfer->ledgerTransaction, 'first');

        $this->expectException(TransactionAlreadyReversedException::class);
        $this->reversals->handle($ali, $transfer->ledgerTransaction->fresh(), 'second');
    }

    public function test_api_reversal_endpoint_success_and_conflict(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 400_000);
        $to = $this->fundedWallet($ahmed, 0);

        $transfer = $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 50_000,
        ));

        $txnId = $transfer->ledgerTransaction->id;

        Sanctum::actingAs($ali);
            $this->postJson('/api/transactions/'.$txnId.'/reverse', [
                'reason' => 'API reverse',
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_reversal', true)
            ->assertJsonPath('data.reverses_ledger_transaction_id', $txnId);

        Sanctum::actingAs($ali);
            $this->postJson('/api/transactions/'.$txnId.'/reverse', [
                'reason' => 'again',
            ])
            ->assertStatus(409);

        $this->assertSame(400_000, $from->fresh()->balance_minor);
        $this->assertSame(0, $to->fresh()->balance_minor);
        $this->assertSame(2, LedgerTransaction::query()->count());
    }

    public function test_other_user_cannot_reverse_transfer(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 200_000);
        $to = $this->fundedWallet($ahmed, 0);

        $transfer = $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 20_000,
        ));

        Sanctum::actingAs($ahmed);
            $this->postJson('/api/transactions/'.$transfer->ledgerTransaction->id.'/reverse')
            ->assertForbidden();
    }

    private function fundedWallet(User $user, int $balanceMinor, CurrencyCode $currency = CurrencyCode::PKR): Wallet
    {
        $wallet = $this->wallets->handle($user, $currency);
        $wallet->balance_minor = $balanceMinor;
        $wallet->save();

        return $wallet->fresh(['ledgerAccount']);
    }
}
