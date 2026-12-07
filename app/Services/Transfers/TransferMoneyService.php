<?php

namespace App\Services\Transfers;

use App\Enums\IdempotencyKeyStatus;
use App\Enums\WalletStatus;
use App\Exceptions\CurrencyMismatchException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWalletForTransferException;
use App\Exceptions\SelfTransferNotAllowedException;
use App\Exceptions\WalletAccessDeniedException;
use App\Exceptions\WalletNotFoundException;
use App\Models\IdempotencyKey;
use App\Models\LedgerAccount;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Audit\AuditLogger;
use App\Services\Idempotency\IdempotencyService;
use App\Services\Ledger\LedgerPostingService;
use App\Services\Ledger\PostingLine;
use App\Services\Ledger\PostJournalCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Wallet-to-wallet transfer engine with optional idempotency.
 *
 * Locks wallets/accounts in deterministic id order, posts a balanced journal,
 * then updates cached balances — all in one DB transaction.
 */
class TransferMoneyService
{
    public function __construct(
        private readonly LedgerPostingService $ledger,
        private readonly IdempotencyService $idempotency,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(TransferMoneyCommand $command): TransferResult
    {
        if ($command->fromWalletId === $command->toWalletId) {
            throw new SelfTransferNotAllowedException();
        }

        if ($command->idempotencyKey !== null) {
            return $this->handleWithIdempotency($command);
        }

        return DB::transaction(fn (): TransferResult => $this->executeTransfer($command));
    }

    private function handleWithIdempotency(TransferMoneyCommand $command): TransferResult
    {
        $hash = $this->idempotency->hashPayload($command->idempotencyPayload());
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($command, $hash): TransferResult {
                    $record = $this->idempotency->claim(
                        user: $command->actor,
                        operation: IdempotencyService::OPERATION_TRANSFERS,
                        key: (string) $command->idempotencyKey,
                        requestHash: $hash,
                    );

                    if ($record->status === IdempotencyKeyStatus::Completed) {
                        return $this->replay($record);
                    }

                    $result = $this->executeTransfer($command);

                    $this->idempotency->complete(
                        record: $record,
                        ledgerTransactionId: $result->ledgerTransaction->id,
                        responseBody: [
                            'reference' => $result->reference(),
                            'from_wallet_id' => $result->fromWallet->id,
                            'to_wallet_id' => $result->toWallet->id,
                            'amount_minor' => $command->amountMinor,
                        ],
                    );

                    return $result;
                });
            } catch (\Illuminate\Database\QueryException $exception) {
                if ($attempt < $maxAttempts && $this->isRetryableConcurrencyError($exception)) {
                    usleep(25_000 * $attempt);

                    continue;
                }

                throw $exception;
            }
        }

        throw new \RuntimeException('Idempotent transfer failed after concurrency retries.');
    }

    private function isRetryableConcurrencyError(\Illuminate\Database\QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'Deadlock found')
            || str_contains($message, 'SQLSTATE[40001]')
            || str_contains($message, 'SQLSTATE[23000]')
            || str_contains($message, 'Duplicate entry');
    }

    private function executeTransfer(TransferMoneyCommand $command): TransferResult
    {
        [$fromWallet, $toWallet] = $this->lockWalletsOrdered(
            $command->fromWalletId,
            $command->toWalletId,
        );

        $this->assertActorOwnsSender($command->actor, $fromWallet);
        $this->assertWalletReady($fromWallet, 'Sender');
        $this->assertWalletReady($toWallet, 'Receiver');
        $this->assertSameCurrency($fromWallet, $toWallet);
        $this->assertSufficientBalance($fromWallet, $command->amountMinor);

        [$fromAccount, $toAccount] = $this->lockAccountsOrdered($fromWallet, $toWallet);

        $reference = $command->reference ?: $this->generateReference();

        $journal = $this->ledger->post(PostJournalCommand::make(
            reference: $reference,
            currency: $fromWallet->currency,
            lines: [
                PostingLine::debit(
                    $fromAccount->id,
                    $command->amountMinor,
                    'Transfer out',
                ),
                PostingLine::credit(
                    $toAccount->id,
                    $command->amountMinor,
                    'Transfer in',
                ),
            ],
            description: $command->description ?? sprintf(
                'Transfer from wallet %d to wallet %d',
                $fromWallet->id,
                $toWallet->id,
            ),
            metadata: [
                'type' => 'wallet_transfer',
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount_minor' => $command->amountMinor,
                'actor_user_id' => $command->actor->id,
            ],
        ));

        $fromWallet->balance_minor -= $command->amountMinor;
        $fromWallet->save();

        $toWallet->balance_minor += $command->amountMinor;
        $toWallet->save();

        $this->audit->log(
            'transfer.completed',
            $command->actor,
            LedgerTransaction::class,
            $journal->id,
            [
                'reference' => $journal->reference,
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount_minor' => $command->amountMinor,
                'currency' => $fromWallet->currency->value,
            ],
        );

        return new TransferResult(
            ledgerTransaction: $journal,
            fromWallet: $fromWallet->fresh(['ledgerAccount']),
            toWallet: $toWallet->fresh(['ledgerAccount']),
            replayed: false,
        );
    }

    private function replay(IdempotencyKey $record): TransferResult
    {
        $transaction = LedgerTransaction::query()
            ->with('entries')
            ->findOrFail($record->ledger_transaction_id);

        $fromWalletId = (int) ($record->response_body['from_wallet_id'] ?? $transaction->metadata['from_wallet_id']);
        $toWalletId = (int) ($record->response_body['to_wallet_id'] ?? $transaction->metadata['to_wallet_id']);

        return new TransferResult(
            ledgerTransaction: $transaction,
            fromWallet: Wallet::query()->with('ledgerAccount')->findOrFail($fromWalletId),
            toWallet: Wallet::query()->with('ledgerAccount')->findOrFail($toWalletId),
            replayed: true,
        );
    }

    /**
     * @return array{0: Wallet, 1: Wallet}
     */
    private function lockWalletsOrdered(int $fromWalletId, int $toWalletId): array
    {
        $ids = [$fromWalletId, $toWalletId];
        sort($ids);

        $locked = [];
        foreach ($ids as $id) {
            $wallet = Wallet::query()->whereKey($id)->lockForUpdate()->first();

            if ($wallet === null) {
                throw new WalletNotFoundException(sprintf('Wallet %d was not found.', $id));
            }

            $locked[$wallet->id] = $wallet;
        }

        return [$locked[$fromWalletId], $locked[$toWalletId]];
    }

    /**
     * @return array{0: LedgerAccount, 1: LedgerAccount}
     */
    private function lockAccountsOrdered(Wallet $fromWallet, Wallet $toWallet): array
    {
        $walletIds = [$fromWallet->id, $toWallet->id];

        $accounts = LedgerAccount::query()
            ->whereIn('wallet_id', $walletIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('wallet_id');

        if ($accounts->count() !== 2) {
            throw new InvalidWalletForTransferException(
                'Both wallets must have a ledger account before transferring.',
            );
        }

        return [$accounts[$fromWallet->id], $accounts[$toWallet->id]];
    }

    private function assertActorOwnsSender(User $actor, Wallet $fromWallet): void
    {
        if ((int) $actor->id !== (int) $fromWallet->user_id) {
            throw new WalletAccessDeniedException('You can only transfer from your own wallet.');
        }
    }

    private function assertWalletReady(Wallet $wallet, string $label): void
    {
        if ($wallet->status !== WalletStatus::Active) {
            throw new InvalidWalletForTransferException(sprintf(
                '%s wallet is %s.',
                $label,
                $wallet->status->value,
            ));
        }
    }

    private function assertSameCurrency(Wallet $from, Wallet $to): void
    {
        if ($from->currency !== $to->currency) {
            throw new CurrencyMismatchException(sprintf(
                'Cannot transfer between %s and %s wallets.',
                $from->currency->value,
                $to->currency->value,
            ));
        }
    }

    private function assertSufficientBalance(Wallet $from, int $amountMinor): void
    {
        if ($from->balance_minor < $amountMinor) {
            throw new InsufficientBalanceException($from->balance_minor, $amountMinor);
        }
    }

    private function generateReference(): string
    {
        return 'TRF-'.Str::upper((string) Str::ulid());
    }
}
