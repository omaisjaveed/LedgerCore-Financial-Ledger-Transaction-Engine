<?php

namespace App\Services\Ledger;

use App\Enums\LedgerEntryDirection;
use App\Enums\LedgerTransactionStatus;
use App\Enums\WalletStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWalletForTransferException;
use App\Exceptions\TransactionAlreadyReversedException;
use App\Exceptions\TransactionNotReversibleException;
use App\Exceptions\WalletAccessDeniedException;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a compensating posted journal that flips every original entry.
 * Never edits or deletes the original posted transaction/entries.
 */
class ReverseLedgerTransactionService
{
    public function __construct(
        private readonly LedgerPostingService $ledger,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(
        User $actor,
        LedgerTransaction $original,
        ?string $reason = null,
        ?string $reference = null,
    ): LedgerTransaction {
        return DB::transaction(function () use ($actor, $original, $reason, $reference): LedgerTransaction {
            /** @var LedgerTransaction $locked */
            $locked = LedgerTransaction::query()
                ->whereKey($original->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertReversible($locked);
            $this->assertNotAlreadyReversed($locked);
            $this->assertActorMayReverse($actor, $locked);

            $locked->load('entries.account');

            $walletIds = $this->walletIdsTouchedBy($locked);
            $walletsById = $this->lockWalletsOrdered($walletIds);

            // Pre-check wallet cache restore before posting the compensating journal.
            $this->assertTransferCachesCanBeRestored($locked, $walletsById);

            $lines = $locked->entries->map(function (LedgerEntry $entry): PostingLine {
                $opposite = $entry->direction === LedgerEntryDirection::Debit
                    ? LedgerEntryDirection::Credit
                    : LedgerEntryDirection::Debit;

                return new PostingLine(
                    ledgerAccountId: $entry->ledger_account_id,
                    direction: $opposite,
                    amountMinor: $entry->amount_minor,
                    description: 'Reversal of entry #'.$entry->id,
                );
            })->all();

            $reversalReference = $reference ?: ('REV-'.$locked->reference.'-'.Str::upper(Str::random(8)));

            $reversal = $this->ledger->post(PostJournalCommand::make(
                reference: $reversalReference,
                currency: $locked->currency,
                lines: $lines,
                description: $reason ?: sprintf('Reversal of %s', $locked->reference),
                metadata: [
                    'type' => 'reversal',
                    'reverses_reference' => $locked->reference,
                    'reverses_ledger_transaction_id' => $locked->id,
                    'actor_user_id' => $actor->id,
                    'reason' => $reason,
                ],
                reversesLedgerTransactionId: $locked->id,
            ));

            $this->restoreWalletCachesIfTransfer($locked, $walletsById);

            $this->audit->log(
                'transfer.reversed',
                $actor,
                LedgerTransaction::class,
                $reversal->id,
                [
                    'reversal_reference' => $reversal->reference,
                    'original_reference' => $locked->reference,
                    'original_id' => $locked->id,
                    'reason' => $reason,
                ],
            );

            return $reversal->fresh(['entries.account', 'reverses']);
        });
    }

    private function assertReversible(LedgerTransaction $transaction): void
    {
        if ($transaction->status !== LedgerTransactionStatus::Posted) {
            throw new TransactionNotReversibleException(
                'Only posted ledger transactions can be reversed.',
            );
        }

        if ($transaction->reverses_ledger_transaction_id !== null) {
            throw new TransactionNotReversibleException(
                'A reversal journal cannot be reversed again in Phase 6.',
            );
        }
    }

    private function assertNotAlreadyReversed(LedgerTransaction $transaction): void
    {
        $exists = LedgerTransaction::query()
            ->where('reverses_ledger_transaction_id', $transaction->id)
            ->lockForUpdate()
            ->exists();

        if ($exists) {
            throw new TransactionAlreadyReversedException($transaction->reference);
        }
    }

    private function assertActorMayReverse(User $actor, LedgerTransaction $transaction): void
    {
        $metadata = $transaction->metadata ?? [];
        $fromWalletId = $metadata['from_wallet_id'] ?? null;

        if ($fromWalletId !== null) {
            $wallet = Wallet::query()->find((int) $fromWalletId);

            if ($wallet !== null && (int) $wallet->user_id === (int) $actor->id) {
                return;
            }
        }

        $actorUserId = $metadata['actor_user_id'] ?? null;
        if ($actorUserId !== null && (int) $actorUserId === (int) $actor->id) {
            return;
        }

        throw new WalletAccessDeniedException('You are not allowed to reverse this transaction.');
    }

    /**
     * @return list<int>
     */
    private function walletIdsTouchedBy(LedgerTransaction $transaction): array
    {
        return $transaction->entries
            ->map(fn (LedgerEntry $entry) => $entry->account?->wallet_id)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $walletIds
     * @return array<int, Wallet>
     */
    private function lockWalletsOrdered(array $walletIds): array
    {
        $locked = [];

        foreach ($walletIds as $walletId) {
            $wallet = Wallet::query()->whereKey($walletId)->lockForUpdate()->first();

            if ($wallet === null) {
                continue;
            }

            $locked[$wallet->id] = $wallet;
        }

        return $locked;
    }

    /**
     * @param  array<int, Wallet>  $walletsById
     */
    private function assertTransferCachesCanBeRestored(LedgerTransaction $original, array $walletsById): void
    {
        $metadata = $original->metadata ?? [];

        if (($metadata['type'] ?? null) !== 'wallet_transfer') {
            return;
        }

        $toWalletId = (int) ($metadata['to_wallet_id'] ?? 0);
        $amountMinor = (int) ($metadata['amount_minor'] ?? 0);
        $toWallet = $walletsById[$toWalletId] ?? null;

        if ($toWallet === null) {
            throw new TransactionNotReversibleException('Transfer receiver wallet no longer exists.');
        }

        if ($toWallet->status === WalletStatus::Closed) {
            throw new InvalidWalletForTransferException('Cannot reverse a transfer involving a closed wallet.');
        }

        if ($toWallet->balance_minor < $amountMinor) {
            throw new InsufficientBalanceException($toWallet->balance_minor, $amountMinor);
        }
    }

    /**
     * @param  array<int, Wallet>  $walletsById
     */
    private function restoreWalletCachesIfTransfer(LedgerTransaction $original, array $walletsById): void
    {
        $metadata = $original->metadata ?? [];

        if (($metadata['type'] ?? null) !== 'wallet_transfer') {
            return;
        }

        $fromWalletId = (int) ($metadata['from_wallet_id'] ?? 0);
        $toWalletId = (int) ($metadata['to_wallet_id'] ?? 0);
        $amountMinor = (int) ($metadata['amount_minor'] ?? 0);

        $fromWallet = $walletsById[$fromWalletId] ?? null;
        $toWallet = $walletsById[$toWalletId] ?? null;

        if ($fromWallet === null || $toWallet === null) {
            throw new TransactionNotReversibleException('Transfer wallets no longer exist.');
        }

        $fromWallet->balance_minor += $amountMinor;
        $fromWallet->save();

        $toWallet->balance_minor -= $amountMinor;
        $toWallet->save();
    }
}
