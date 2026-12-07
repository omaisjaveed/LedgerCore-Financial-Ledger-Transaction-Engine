<?php

namespace App\Services\Ledger;

use App\Enums\LedgerTransactionStatus;
use App\Exceptions\DuplicateJournalReferenceException;
use App\Exceptions\InvalidLedgerLifecycleException;
use App\Exceptions\UnbalancedJournalException;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Double-entry ledger posting engine.
 *
 * Lifecycle: pending → posted | failed
 * Posted entries are immutable. Wallet cache updates belong to Phase 4+.
 */
class LedgerPostingService
{
    public function __construct(
        private readonly JournalValidator $validator,
    ) {}

    /**
     * Create a balanced pending journal (not yet posted).
     */
    public function createPending(PostJournalCommand $command): LedgerTransaction
    {
        return $this->persist($command, LedgerTransactionStatus::Pending);
    }

    /**
     * Atomically create and post a balanced journal.
     * Any failure rolls back the entire journal.
     */
    public function post(PostJournalCommand $command): LedgerTransaction
    {
        return DB::transaction(function () use ($command): LedgerTransaction {
            $transaction = $this->persist($command, LedgerTransactionStatus::Pending);

            return $this->markPosted($transaction);
        });
    }

    /**
     * Post an existing pending journal after re-validation.
     */
    public function commit(LedgerTransaction $transaction): LedgerTransaction
    {
        return DB::transaction(function () use ($transaction): LedgerTransaction {
            $locked = LedgerTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== LedgerTransactionStatus::Pending) {
                throw new InvalidLedgerLifecycleException(sprintf(
                    'Only pending journals can be posted. Current status: %s.',
                    $locked->status->value,
                ));
            }

            $locked->load('entries.account');

            $lines = $locked->entries->map(function (LedgerEntry $entry): PostingLine {
                return new PostingLine(
                    ledgerAccountId: $entry->ledger_account_id,
                    direction: $entry->direction,
                    amountMinor: $entry->amount_minor,
                    description: $entry->description,
                );
            })->all();

            $this->validator->validateForPosting($locked->currency, $lines);

            return $this->markPosted($locked);
        });
    }

    /**
     * Mark a pending journal as failed (audit trail preserved, not posted).
     */
    public function fail(LedgerTransaction $transaction, ?string $reason = null): LedgerTransaction
    {
        return DB::transaction(function () use ($transaction, $reason): LedgerTransaction {
            $locked = LedgerTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== LedgerTransactionStatus::Pending) {
                throw new InvalidLedgerLifecycleException(sprintf(
                    'Only pending journals can be marked failed. Current status: %s.',
                    $locked->status->value,
                ));
            }

            $metadata = $locked->metadata ?? [];
            if ($reason !== null) {
                $metadata['failure_reason'] = $reason;
            }

            $locked->status = LedgerTransactionStatus::Failed;
            $locked->metadata = $metadata;
            $locked->posted_at = null;
            $locked->save();

            return $locked->fresh(['entries.account']);
        });
    }

    private function persist(PostJournalCommand $command, LedgerTransactionStatus $status): LedgerTransaction
    {
        $this->validator->validateForPosting($command->currency, $command->lines);

        if (LedgerTransaction::query()->where('reference', $command->reference)->exists()) {
            throw new DuplicateJournalReferenceException($command->reference);
        }

        try {
            return DB::transaction(function () use ($command, $status): LedgerTransaction {
                $transaction = LedgerTransaction::query()->create([
                    'reference' => $command->reference,
                    'status' => $status,
                    'currency' => $command->currency,
                    'description' => $command->description,
                    'metadata' => $command->metadata,
                    'posted_at' => null,
                    'reverses_ledger_transaction_id' => $command->reversesLedgerTransactionId,
                ]);

                foreach ($command->lines as $line) {
                    LedgerEntry::query()->create([
                        'ledger_transaction_id' => $transaction->id,
                        'ledger_account_id' => $line->ledgerAccountId,
                        'direction' => $line->direction,
                        'amount_minor' => $line->amountMinor,
                        'currency' => $command->currency,
                        'description' => $line->description,
                        'created_at' => now(),
                    ]);
                }

                $transaction->load('entries');

                if (! $transaction->isBalanced()) {
                    throw new UnbalancedJournalException(
                        $transaction->totalDebitsMinor(),
                        $transaction->totalCreditsMinor(),
                    );
                }

                if (! $transaction->hasSingleCurrency()) {
                    throw new \App\Exceptions\CurrencyMismatchException(
                        'Persisted entries do not share a single currency with the journal.',
                    );
                }

                return $transaction->fresh(['entries.account']);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueReferenceViolation($exception)) {
                throw new DuplicateJournalReferenceException($command->reference);
            }

            if ($command->reversesLedgerTransactionId !== null
                && $this->isUniqueReversalViolation($exception)) {
                throw new \App\Exceptions\TransactionAlreadyReversedException(
                    (string) $command->reversesLedgerTransactionId,
                );
            }

            throw $exception;
        }
    }

    private function markPosted(LedgerTransaction $transaction): LedgerTransaction
    {
        $transaction->status = LedgerTransactionStatus::Posted;
        $transaction->posted_at = now();
        $transaction->save();

        return $transaction->fresh(['entries.account']);
    }

    private function isUniqueReferenceViolation(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'ledger_transactions_reference_unique')
            || (str_contains($message, 'Duplicate entry')
                && str_contains($message, 'reference'));
    }

    private function isUniqueReversalViolation(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'ledger_transactions_reverses_ledger_transaction_id_unique')
            || (str_contains($message, 'Duplicate entry')
                && str_contains($message, 'reverses_ledger_transaction_id'));
    }
}
