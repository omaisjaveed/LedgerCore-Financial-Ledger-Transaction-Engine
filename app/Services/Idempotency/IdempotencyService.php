<?php

namespace App\Services\Idempotency;

use App\Enums\IdempotencyKeyStatus;
use App\Exceptions\IdempotencyConflictException;
use App\Models\IdempotencyKey;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class IdempotencyService
{
    public const OPERATION_TRANSFERS = 'transfers';

    /**
     * Canonical hash of the request payload for conflict detection.
     *
     * @param  array<string, mixed>  $payload
     */
    public function hashPayload(array $payload): string
    {
        ksort($payload);

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    /**
     * Claim or load an idempotency row under row lock.
     * Caller must already be inside a DB transaction.
     */
    public function claim(User $user, string $operation, string $key, string $requestHash): IdempotencyKey
    {
        $existing = IdempotencyKey::query()
            ->where('user_id', $user->id)
            ->where('operation', $operation)
            ->where('key', $key)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            $this->assertSameHash($existing, $requestHash);

            return $existing;
        }

        try {
            // INSERT IGNORE-style conflict handling: unique races are expected under concurrency.
            DB::table('idempotency_keys')->insertOrIgnore([
                'user_id' => $user->id,
                'operation' => $operation,
                'key' => $key,
                'request_hash' => $requestHash,
                'status' => IdempotencyKeyStatus::Processing->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            // Deadlocks can still happen around the unique index; caller may retry.
            if (! $this->isUniqueViolation($exception) && ! $this->isDeadlock($exception)) {
                throw $exception;
            }
        }

        $record = IdempotencyKey::query()
            ->where('user_id', $user->id)
            ->where('operation', $operation)
            ->where('key', $key)
            ->lockForUpdate()
            ->firstOrFail();

        $this->assertSameHash($record, $requestHash);

        return $record;
    }

    private function isDeadlock(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'Deadlock found')
            || str_contains($message, 'SQLSTATE[40001]');
    }

    /**
     * @param  array<string, mixed>  $responseBody
     */
    public function complete(
        IdempotencyKey $record,
        int $ledgerTransactionId,
        array $responseBody,
    ): IdempotencyKey {
        $record->status = IdempotencyKeyStatus::Completed;
        $record->ledger_transaction_id = $ledgerTransactionId;
        $record->response_body = $responseBody;
        $record->save();

        return $record->fresh();
    }

    private function assertSameHash(IdempotencyKey $record, string $requestHash): void
    {
        if (! hash_equals($record->request_hash, $requestHash)) {
            throw new IdempotencyConflictException();
        }
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'idempotency_keys_user_id_operation_key_unique')
            || str_contains($message, 'Duplicate entry');
    }
}
