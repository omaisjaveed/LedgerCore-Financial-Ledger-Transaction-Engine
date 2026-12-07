<?php

namespace Tests\Feature;

use Laravel\Sanctum\Sanctum;
use App\Enums\CurrencyCode;
use App\Enums\LedgerTransactionStatus;
use App\Enums\WalletStatus;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWalletForTransferException;
use App\Exceptions\SelfTransferNotAllowedException;
use App\Exceptions\WalletAccessDeniedException;
use App\Exceptions\WalletNotFoundException;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferMoneyTest extends TestCase
{
    use RefreshDatabase;

    private TransferMoneyService $transfers;

    private CreateWalletService $wallets;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transfers = app(TransferMoneyService::class);
        $this->wallets = app(CreateWalletService::class);
    }

    public function test_successful_transfer_updates_balances_and_posts_ledger(): void
    {
        $ali = User::factory()->create(['name' => 'Ali']);
        $ahmed = User::factory()->create(['name' => 'Ahmed']);

        $aliWallet = $this->fundedWallet($ali, 1_000_000);
        $ahmedWallet = $this->fundedWallet($ahmed, 500_000);

        $result = $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $aliWallet->id,
            toWalletId: $ahmedWallet->id,
            amountMinor: 300_000,
            description: 'Ali to Ahmed',
            reference: 'TRF-TEST-SUCCESS',
        ));

        $this->assertSame('TRF-TEST-SUCCESS', $result->reference());
        $this->assertSame(LedgerTransactionStatus::Posted, $result->ledgerTransaction->status);
        $this->assertSame(700_000, $result->fromWallet->balance_minor);
        $this->assertSame(800_000, $result->toWallet->balance_minor);

        $this->assertDatabaseHas('ledger_entries', [
            'ledger_account_id' => $aliWallet->ledgerAccount->id,
            'direction' => 'debit',
            'amount_minor' => 300_000,
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'ledger_account_id' => $ahmedWallet->ledgerAccount->id,
            'direction' => 'credit',
            'amount_minor' => 300_000,
        ]);
    }

    public function test_insufficient_balance_is_rejected(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 100_000);
        $ahmedWallet = $this->fundedWallet($ahmed, 0);

        $this->expectException(InsufficientBalanceException::class);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $aliWallet->id,
            toWalletId: $ahmedWallet->id,
            amountMinor: 100_001,
        ));
    }

    public function test_suspended_wallet_cannot_send_or_receive(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 500_000);
        $ahmedWallet = $this->fundedWallet($ahmed, 0);

        $aliWallet->status = WalletStatus::Suspended;
        $aliWallet->save();

        $this->expectException(InvalidWalletForTransferException::class);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $aliWallet->id,
            toWalletId: $ahmedWallet->id,
            amountMinor: 1000,
        ));
    }

    public function test_failed_transfer_rolls_back_balances_and_ledger(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 500_000);
        $ahmedWallet = $this->fundedWallet($ahmed, 100_000);

        LedgerTransaction::factory()->create([
            'reference' => 'TRF-DUPLICATE',
            'status' => LedgerTransactionStatus::Posted,
            'currency' => CurrencyCode::PKR,
        ]);

        $entriesBefore = LedgerEntry::query()->count();

        try {
            $this->transfers->handle(new TransferMoneyCommand(
                actor: $ali,
                fromWalletId: $aliWallet->id,
                toWalletId: $ahmedWallet->id,
                amountMinor: 50_000,
                reference: 'TRF-DUPLICATE',
            ));
            $this->fail('Expected duplicate reference to fail the transfer');
        } catch (\Throwable) {
            // expected from posting engine
        }

        $this->assertSame(500_000, $aliWallet->fresh()->balance_minor);
        $this->assertSame(100_000, $ahmedWallet->fresh()->balance_minor);
        $this->assertSame($entriesBefore, LedgerEntry::query()->count());
    }

    public function test_invalid_receiver_wallet_is_rejected(): void
    {
        $ali = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 500_000);

        $this->expectException(WalletNotFoundException::class);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $aliWallet->id,
            toWalletId: 999999,
            amountMinor: 1000,
        ));
    }

    public function test_self_transfer_is_rejected(): void
    {
        $ali = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 500_000);

        $this->expectException(SelfTransferNotAllowedException::class);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $aliWallet->id,
            toWalletId: $aliWallet->id,
            amountMinor: 1000,
        ));
    }

    public function test_currency_mismatch_is_rejected(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();

        $pkrWallet = $this->fundedWallet($ali, 500_000, CurrencyCode::PKR);
        $usdWallet = $this->fundedWallet($ahmed, 500_000, CurrencyCode::USD);

        $this->expectException(CurrencyMismatchException::class);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $pkrWallet->id,
            toWalletId: $usdWallet->id,
            amountMinor: 1000,
        ));
    }

    public function test_user_cannot_transfer_from_another_users_wallet(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 500_000);
        $ahmedWallet = $this->fundedWallet($ahmed, 0);

        $this->expectException(WalletAccessDeniedException::class);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ahmed,
            fromWalletId: $aliWallet->id,
            toWalletId: $ahmedWallet->id,
            amountMinor: 1000,
        ));
    }

    public function test_api_transfer_endpoint_success(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 1_000_000);
        $ahmedWallet = $this->fundedWallet($ahmed, 0);

        Sanctum::actingAs($ali); $response = $this->postJson('/api/transfers', [
            'from_wallet_id' => $aliWallet->id,
            'to_wallet_id' => $ahmedWallet->id,
            'amount_minor' => 250_000,
            'description' => 'API transfer',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.from_wallet.balance_minor', 750_000)
            ->assertJsonPath('data.to_wallet.balance_minor', 250_000);

        $this->assertNotEmpty($response->json('data.reference'));
    }

    public function test_api_transfer_rejects_insufficient_balance(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $aliWallet = $this->fundedWallet($ali, 1000);
        $ahmedWallet = $this->fundedWallet($ahmed, 0);

        Sanctum::actingAs($ali); $this->postJson('/api/transfers', [
            'from_wallet_id' => $aliWallet->id,
            'to_wallet_id' => $ahmedWallet->id,
            'amount_minor' => 1001,
        ])->assertStatus(422);
    }

    private function fundedWallet(User $user, int $balanceMinor, CurrencyCode $currency = CurrencyCode::PKR): Wallet
    {
        $wallet = $this->wallets->handle($user, $currency);
        $wallet->balance_minor = $balanceMinor;
        $wallet->save();

        return $wallet->fresh(['ledgerAccount']);
    }
}
