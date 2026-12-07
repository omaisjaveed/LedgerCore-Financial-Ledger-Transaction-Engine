<?php

namespace Tests\Feature;

use Laravel\Sanctum\Sanctum;
use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerAccountType;
use App\Enums\ReconciliationFindingCode;
use App\Enums\ReconciliationRunStatus;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Ledger\LedgerPostingService;
use App\Services\Ledger\PostingLine;
use App\Services\Ledger\PostJournalCommand;
use App\Services\Reconciliation\ReconciliationService;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReconciliationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReconciliationService $reconciliation;

    private CreateWalletService $wallets;

    private TransferMoneyService $transfers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reconciliation = app(ReconciliationService::class);
        $this->wallets = app(CreateWalletService::class);
        $this->transfers = app(TransferMoneyService::class);
    }

    public function test_clean_run_when_cache_matches_ledger(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 1_000_000);
        $to = $this->fundedWallet($ahmed, 0);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 250_000,
        ));

        $run = $this->reconciliation->run($ali);

        $this->assertSame(ReconciliationRunStatus::Clean, $run->status);
        $this->assertSame(0, $run->findings_count);
        $this->assertSame(2, $run->wallets_checked);
        $this->assertGreaterThanOrEqual(1, $run->journals_checked);
    }

    public function test_detects_wallet_balance_mismatch_without_mutating_ledger(): void
    {
        $ali = User::factory()->create();
        $wallet = $this->fundedWallet($ali, 100_000);

        // Corrupt cache only — ledger stays at 0 for a brand-new unfunded ledger path.
        // Fund via direct cache after creating wallet with ledger account that has no posted entries.
        $wallet->balance_minor = 55_000;
        $wallet->save();

        $entriesBefore = LedgerEntry::query()->count();
        $run = $this->reconciliation->run($ali);

        $this->assertSame(ReconciliationRunStatus::IssuesFound, $run->status);
        $this->assertTrue(
            $run->findings->contains(
                fn ($f) => $f->code === ReconciliationFindingCode::WalletBalanceMismatch
                    && (int) $f->entity_id === $wallet->id
            )
        );
        $this->assertSame(55_000, $wallet->fresh()->balance_minor);
        $this->assertSame($entriesBefore, LedgerEntry::query()->count());
    }

    public function test_detects_missing_ledger_account(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::factory()->for($user)->withBalance(10_000)->create();

        $run = $this->reconciliation->run($user);

        $this->assertTrue(
            $run->findings->contains(
                fn ($f) => $f->code === ReconciliationFindingCode::MissingLedgerAccount
                    && (int) $f->entity_id === $wallet->id
            )
        );
    }

    public function test_detects_unbalanced_posted_journal(): void
    {
        $user = User::factory()->create();
        $wallet = $this->fundedWallet($user, 0);
        $account = $wallet->ledgerAccount;
        $other = LedgerAccount::factory()->create(['currency' => CurrencyCode::PKR]);

        $journal = LedgerTransaction::factory()->posted()->create([
            'reference' => 'TXN-UNBAL-RECON',
            'currency' => CurrencyCode::PKR,
        ]);

        // Bypass posting engine to plant an invalid posted journal for detection.
        LedgerEntry::factory()->for($journal, 'transaction')->for($account, 'account')->debit(1000)->create([
            'currency' => CurrencyCode::PKR,
        ]);
        LedgerEntry::factory()->for($journal, 'transaction')->for($other, 'account')->credit(400)->create([
            'currency' => CurrencyCode::PKR,
        ]);

        $run = $this->reconciliation->run($user);

        $this->assertTrue(
            $run->findings->contains(
                fn ($f) => $f->code === ReconciliationFindingCode::UnbalancedJournal
                    && (int) $f->entity_id === $journal->id
            )
        );
    }

    public function test_api_can_run_and_fetch_reconciliation_report(): void
    {
        $admin = User::factory()->admin()->create();
        $this->fundedWallet($admin, 0);

        Sanctum::actingAs($admin);
        $create = $this->postJson('/api/reconciliations');
        $create->assertCreated()
            ->assertJsonPath('data.status', 'clean');

        $id = $create->json('data.id');

        Sanctum::actingAs($admin);
        $this->getJson('/api/reconciliations/'.$id)
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.findings_count', 0);

        Sanctum::actingAs($admin);
        $this->getJson('/api/reconciliations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $id);
    }

    public function test_non_admin_cannot_run_reconciliation_api(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);
        $this->postJson('/api/reconciliations')->assertForbidden();
        $this->getJson('/api/reconciliations')->assertForbidden();
    }

    public function test_reconciliation_does_not_fix_mismatched_cache(): void
    {
        $user = User::factory()->create();
        $wallet = $this->fundedWallet($user, 0);
        $wallet->balance_minor = 999;
        $wallet->save();

        $this->reconciliation->run($user);

        $this->assertSame(999, $wallet->fresh()->balance_minor);
        $this->assertDatabaseMissing('ledger_transactions', [
            'description' => 'auto-fix',
        ]);
    }

    private function fundedWallet(User $user, int $balanceMinor, CurrencyCode $currency = CurrencyCode::PKR): Wallet
    {
        $wallet = $this->wallets->handle($user, $currency);

        if ($balanceMinor > 0) {
            $clearing = LedgerAccount::query()->firstOrCreate(
                ['code' => 'SYSTEM-OPENING-CLEARING-'.$currency->value],
                [
                    'wallet_id' => null,
                    'name' => 'System Opening Clearing',
                    'type' => LedgerAccountType::Equity,
                    'currency' => $currency,
                    'status' => LedgerAccountStatus::Active,
                ],
            );

            app(LedgerPostingService::class)->post(PostJournalCommand::make(
                reference: 'OPEN-'.$wallet->id.'-'.Str::upper(Str::random(8)),
                currency: $currency,
                lines: [
                    PostingLine::debit($clearing->id, $balanceMinor),
                    PostingLine::credit($wallet->ledgerAccount->id, $balanceMinor),
                ],
                description: 'Test opening balance',
                metadata: ['type' => 'opening_balance'],
            ));
        }

        $wallet->balance_minor = $balanceMinor;
        $wallet->save();

        return $wallet->fresh(['ledgerAccount']);
    }
}
