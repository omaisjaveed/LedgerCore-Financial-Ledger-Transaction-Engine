<?php

namespace Tests\Feature;

use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerTransactionStatus;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\DuplicateJournalReferenceException;
use App\Exceptions\InvalidJournalException;
use App\Exceptions\InvalidLedgerLifecycleException;
use App\Exceptions\UnbalancedJournalException;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Services\Ledger\LedgerPostingService;
use App\Services\Ledger\PostingLine;
use App\Services\Ledger\PostJournalCommand;
use App\Services\Wallets\CreateWalletService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class LedgerPostingServiceTest extends TestCase
{
    use RefreshDatabase;

    private LedgerPostingService $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledger = app(LedgerPostingService::class);
    }

    public function test_it_posts_a_balanced_journal_atomically(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $transaction = $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-BALANCED-1',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 300000, 'out'),
                PostingLine::credit($creditAccount->id, 300000, 'in'),
            ],
            description: 'Balanced transfer journal',
            metadata: ['source' => 'phase3-test'],
        ));

        $this->assertSame(LedgerTransactionStatus::Posted, $transaction->status);
        $this->assertNotNull($transaction->posted_at);
        $this->assertTrue($transaction->isBalanced());
        $this->assertTrue($transaction->hasSingleCurrency());
        $this->assertCount(2, $transaction->entries);
        $this->assertSame(300000, $transaction->totalDebitsMinor());
        $this->assertSame(300000, $transaction->totalCreditsMinor());
        $this->assertSame(['source' => 'phase3-test'], $transaction->metadata);
    }

    public function test_unbalanced_journal_is_rejected_and_persists_nothing(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        try {
            $this->ledger->post(PostJournalCommand::make(
                reference: 'TXN-UNBALANCED-1',
                currency: CurrencyCode::PKR,
                lines: [
                    PostingLine::debit($debitAccount->id, 300000),
                    PostingLine::credit($creditAccount->id, 200000),
                ],
            ));
            $this->fail('Expected UnbalancedJournalException');
        } catch (UnbalancedJournalException $exception) {
            $this->assertStringContainsString('debits=300000', $exception->getMessage());
        }

        $this->assertDatabaseMissing('ledger_transactions', ['reference' => 'TXN-UNBALANCED-1']);
        $this->assertSame(0, LedgerEntry::query()->count());
    }

    public function test_currency_mismatch_is_rejected(): void
    {
        $pkrWallet = app(CreateWalletService::class)->handle(User::factory()->create(), CurrencyCode::PKR);
        $usdWallet = app(CreateWalletService::class)->handle(User::factory()->create(), CurrencyCode::USD);

        $this->expectException(CurrencyMismatchException::class);

        $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-MIXED-CURRENCY',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($pkrWallet->ledgerAccount->id, 100),
                PostingLine::credit($usdWallet->ledgerAccount->id, 100),
            ],
        ));
    }

    public function test_duplicate_reference_is_rejected(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $command = PostJournalCommand::make(
            reference: 'TXN-DUP-REF',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 500),
                PostingLine::credit($creditAccount->id, 500),
            ],
        );

        $this->ledger->post($command);

        $this->expectException(DuplicateJournalReferenceException::class);
        $this->ledger->post($command);
    }

    public function test_single_line_journal_is_rejected(): void
    {
        [$debitAccount] = $this->twoActiveAccounts();

        $this->expectException(InvalidJournalException::class);

        $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-ONE-LINE',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 100),
            ],
        ));
    }

    public function test_zero_or_negative_amount_is_rejected(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $this->expectException(InvalidJournalException::class);

        PostingLine::debit($debitAccount->id, 0);
    }

    public function test_inactive_account_cannot_be_posted_to(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();
        $creditAccount->status = LedgerAccountStatus::Suspended;
        $creditAccount->save();

        $this->expectException(InvalidJournalException::class);

        $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-SUSPENDED-ACCOUNT',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 1000),
                PostingLine::credit($creditAccount->id, 1000),
            ],
        ));
    }

    public function test_pending_lifecycle_can_commit_or_fail(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $pending = $this->ledger->createPending(PostJournalCommand::make(
            reference: 'TXN-PENDING-1',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 1500),
                PostingLine::credit($creditAccount->id, 1500),
            ],
        ));

        $this->assertSame(LedgerTransactionStatus::Pending, $pending->status);
        $this->assertNull($pending->posted_at);

        $posted = $this->ledger->commit($pending);
        $this->assertSame(LedgerTransactionStatus::Posted, $posted->status);
        $this->assertNotNull($posted->posted_at);
    }

    public function test_pending_journal_can_be_marked_failed(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $pending = $this->ledger->createPending(PostJournalCommand::make(
            reference: 'TXN-FAIL-1',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 900),
                PostingLine::credit($creditAccount->id, 900),
            ],
        ));

        $failed = $this->ledger->fail($pending, 'validation downstream failed');

        $this->assertSame(LedgerTransactionStatus::Failed, $failed->status);
        $this->assertNull($failed->posted_at);
        $this->assertSame('validation downstream failed', $failed->metadata['failure_reason']);
        $this->assertSame(2, $failed->entries()->count());
    }

    public function test_cannot_commit_a_failed_or_posted_journal(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $posted = $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-ALREADY-POSTED',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 100),
                PostingLine::credit($creditAccount->id, 100),
            ],
        ));

        $this->expectException(InvalidLedgerLifecycleException::class);
        $this->ledger->commit($posted);
    }

    public function test_posted_entries_are_immutable(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $posted = $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-IMMUTABLE',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 100),
                PostingLine::credit($creditAccount->id, 100),
            ],
        ));

        $entry = $posted->entries->first();

        $this->expectException(LogicException::class);
        $entry->update(['amount_minor' => 1]);
    }

    public function test_posted_entries_cannot_be_deleted(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        $posted = $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-NO-DELETE',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($debitAccount->id, 100),
                PostingLine::credit($creditAccount->id, 100),
            ],
        ));

        $this->expectException(LogicException::class);
        $posted->entries->first()->delete();
    }

    public function test_multi_line_balanced_journal_with_more_than_two_entries(): void
    {
        $accounts = [
            $this->makeActiveAccount(),
            $this->makeActiveAccount(),
            $this->makeActiveAccount(),
        ];

        $transaction = $this->ledger->post(PostJournalCommand::make(
            reference: 'TXN-MULTI-LINE',
            currency: CurrencyCode::PKR,
            lines: [
                PostingLine::debit($accounts[0]->id, 1000),
                PostingLine::debit($accounts[1]->id, 500),
                PostingLine::credit($accounts[2]->id, 1500),
            ],
        ));

        $this->assertTrue($transaction->isBalanced());
        $this->assertCount(3, $transaction->entries);
        $this->assertSame(1500, $transaction->totalDebitsMinor());
        $this->assertSame(1500, $transaction->totalCreditsMinor());
    }

    public function test_failed_post_rolls_back_when_reference_conflicts_inside_flow(): void
    {
        [$debitAccount, $creditAccount] = $this->twoActiveAccounts();

        LedgerTransaction::factory()->create([
            'reference' => 'TXN-CONFLICT',
            'status' => LedgerTransactionStatus::Posted,
            'currency' => CurrencyCode::PKR,
        ]);

        $beforeEntries = LedgerEntry::query()->count();

        try {
            $this->ledger->post(PostJournalCommand::make(
                reference: 'TXN-CONFLICT',
                currency: CurrencyCode::PKR,
                lines: [
                    PostingLine::debit($debitAccount->id, 100),
                    PostingLine::credit($creditAccount->id, 100),
                ],
            ));
            $this->fail('Expected DuplicateJournalReferenceException');
        } catch (DuplicateJournalReferenceException) {
            // expected
        }

        $this->assertSame($beforeEntries, LedgerEntry::query()->count());
    }

    /**
     * @return array{0: LedgerAccount, 1: LedgerAccount}
     */
    private function twoActiveAccounts(): array
    {
        return [$this->makeActiveAccount(), $this->makeActiveAccount()];
    }

    private function makeActiveAccount(): LedgerAccount
    {
        $user = User::factory()->create();
        $wallet = app(CreateWalletService::class)->handle($user, CurrencyCode::PKR);

        return $wallet->ledgerAccount;
    }
}
