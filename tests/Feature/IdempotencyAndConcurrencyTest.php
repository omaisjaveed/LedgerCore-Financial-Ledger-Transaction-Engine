<?php

namespace Tests\Feature;

use Laravel\Sanctum\Sanctum;
use App\Enums\CurrencyCode;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class IdempotencyAndConcurrencyTest extends TestCase
{
    /**
     * migrate:fresh per test so parallel workers see committed rows
     * (RefreshDatabase transactions are invisible to other connections).
     */
    use DatabaseMigrations;

    private TransferMoneyService $transfers;

    private CreateWalletService $wallets;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transfers = app(TransferMoneyService::class);
        $this->wallets = app(CreateWalletService::class);
    }

    public function test_same_idempotency_key_and_payload_returns_original_result(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 1_000_000);
        $to = $this->fundedWallet($ahmed, 0);

        $command = new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 250_000,
            idempotencyKey: 'key-same-payload',
        );

        $first = $this->transfers->handle($command);
        $second = $this->transfers->handle($command);

        $this->assertFalse($first->replayed);
        $this->assertTrue($second->replayed);
        $this->assertSame($first->reference(), $second->reference());
        $this->assertSame(750_000, $from->fresh()->balance_minor);
        $this->assertSame(250_000, $to->fresh()->balance_minor);
        $this->assertSame(1, LedgerTransaction::query()->where('metadata->type', 'wallet_transfer')->count());
    }

    public function test_same_idempotency_key_with_different_payload_conflicts(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 1_000_000);
        $to = $this->fundedWallet($ahmed, 0);

        $this->transfers->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 100_000,
            idempotencyKey: 'key-conflict',
        ));

        Sanctum::actingAs($ali); $this->postJson('/api/transfers', [
            'from_wallet_id' => $from->id,
            'to_wallet_id' => $to->id,
            'amount_minor' => 200_000,
        ], [
            'Idempotency-Key' => 'key-conflict',
        ])->assertStatus(409)
            ->assertJsonPath('message', 'Idempotency key was reused with a different payload.');

        $this->assertSame(900_000, $from->fresh()->balance_minor);
        $this->assertSame(100_000, $to->fresh()->balance_minor);
    }

    public function test_api_replays_idempotent_transfer_with_200(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 500_000);
        $to = $this->fundedWallet($ahmed, 0);

        $payload = [
            'from_wallet_id' => $from->id,
            'to_wallet_id' => $to->id,
            'amount_minor' => 50_000,
        ];

        $headers = ['Idempotency-Key' => 'api-replay-key'];

        Sanctum::actingAs($ali); $first = $this->postJson('/api/transfers', $payload, $headers);
        Sanctum::actingAs($ali); $second = $this->postJson('/api/transfers', $payload, $headers);

        $first->assertCreated()->assertJsonPath('data.replayed', false);
        $second->assertOk()->assertJsonPath('data.replayed', true);
        $this->assertSame($first->json('data.reference'), $second->json('data.reference'));
    }

    public function test_concurrent_transfers_cannot_double_spend(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 100_000);
        $to = $this->fundedWallet($ahmed, 0);

        // Two parallel workers each try to send 100_000 from a wallet that only has 100_000.
        $workers = [
            $this->startTransferWorker($ali->id, $from->id, $to->id, 100_000),
            $this->startTransferWorker($ali->id, $from->id, $to->id, 100_000),
        ];

        $outcomes = $this->collectWorkerOutcomes($workers);

        $successes = collect($outcomes)->where('ok', true)->values();
        $failures = collect($outcomes)->where('ok', false)->values();

        $this->assertCount(1, $successes, 'Exactly one transfer should succeed. Outcomes: '.json_encode($outcomes));
        $this->assertCount(1, $failures, 'Exactly one transfer should fail. Outcomes: '.json_encode($outcomes));
        $this->assertSame(0, $from->fresh()->balance_minor);
        $this->assertSame(100_000, $to->fresh()->balance_minor);
        $this->assertSame(1, LedgerTransaction::query()->count());
    }

    public function test_concurrent_same_idempotency_key_creates_one_transfer(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 500_000);
        $to = $this->fundedWallet($ahmed, 0);

        $key = 'concurrent-idem-key';
        $workers = [
            $this->startTransferWorker($ali->id, $from->id, $to->id, 100_000, $key),
            $this->startTransferWorker($ali->id, $from->id, $to->id, 100_000, $key),
        ];

        $outcomes = $this->collectWorkerOutcomes($workers);

        $successes = collect($outcomes)->where('ok', true)->values();

        $this->assertCount(2, $successes, 'Both workers should succeed (one execute, one replay). Outcomes: '.json_encode($outcomes));
        $this->assertSame($successes[0]['reference'], $successes[1]['reference']);
        $this->assertTrue(collect($successes)->contains(fn (array $row) => ($row['replayed'] ?? false) === true));
        $this->assertSame(400_000, $from->fresh()->balance_minor);
        $this->assertSame(100_000, $to->fresh()->balance_minor);
        $this->assertSame(1, LedgerTransaction::query()->count());
    }

    /**
     * @param  list<Process>  $workers
     * @return list<array<string, mixed>>
     */
    private function collectWorkerOutcomes(array $workers): array
    {
        $outcomes = [];

        foreach ($workers as $worker) {
            $worker->wait();
            $output = trim($worker->getOutput()."\n".$worker->getErrorOutput());
            $jsonLine = collect(preg_split('/\r\n|\r|\n/', $output) ?: [])
                ->map(fn (string $line) => trim($line))
                ->last(fn (string $line) => $line !== '' && str_starts_with($line, '{'));

            $decoded = is_string($jsonLine) ? json_decode($jsonLine, true) : null;
            $outcomes[] = is_array($decoded) ? $decoded : [
                'ok' => false,
                'error' => 'InvalidWorkerOutput',
                'message' => $output,
                'exit_code' => $worker->getExitCode(),
            ];
        }

        return $outcomes;
    }

    private function startTransferWorker(
        int $actorId,
        int $fromWalletId,
        int $toWalletId,
        int $amountMinor,
        ?string $idempotencyKey = null,
    ): Process {
        // Avoid project path (em-dash) which breaks PHP CLI on Windows.
        $workerPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ledgercore_transfer_worker.php';
        file_put_contents($workerPath, $this->transferWorkerSource());

        $command = [
            PHP_BINARY,
            $workerPath,
            (string) $actorId,
            (string) $fromWalletId,
            (string) $toWalletId,
            (string) $amountMinor,
        ];

        if ($idempotencyKey !== null) {
            $command[] = $idempotencyKey;
        }

        $env = array_merge($_ENV, $_SERVER, [
            'APP_ENV' => 'testing',
            'LEDGERCORE_BASE' => base_path(),
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'ledgercore_testing',
            'DB_USERNAME' => 'root',
            'DB_PASSWORD' => '',
            'DB_CHARSET' => 'utf8mb4',
            'DB_COLLATION' => 'utf8mb4_unicode_ci',
        ]);

        if (! isset($env['PATH']) && getenv('PATH')) {
            $env['PATH'] = getenv('PATH');
        }

        $process = new Process($command, sys_get_temp_dir(), $env);
        $process->start();

        return $process;
    }

    private function transferWorkerSource(): string
    {
        return <<<'PHP'
<?php

use App\Models\User;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use Illuminate\Contracts\Console\Kernel;

$base = getenv('LEDGERCORE_BASE') ?: dirname(__DIR__, 2);
$base = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $base), DIRECTORY_SEPARATOR);

require $base.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php';

$app = require $base.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'app.php';
$app->make(Kernel::class)->bootstrap();

$actorId = (int) ($argv[1] ?? 0);
$fromWalletId = (int) ($argv[2] ?? 0);
$toWalletId = (int) ($argv[3] ?? 0);
$amountMinor = (int) ($argv[4] ?? 0);
$idempotencyKey = $argv[5] ?? null;

try {
    $actor = User::query()->findOrFail($actorId);

    $result = app(TransferMoneyService::class)->handle(new TransferMoneyCommand(
        actor: $actor,
        fromWalletId: $fromWalletId,
        toWalletId: $toWalletId,
        amountMinor: $amountMinor,
        idempotencyKey: $idempotencyKey,
    ));

    echo json_encode([
        'ok' => true,
        'reference' => $result->reference(),
        'replayed' => $result->replayed,
        'from_balance' => $result->fromWallet->balance_minor,
        'to_balance' => $result->toWallet->balance_minor,
    ], JSON_THROW_ON_ERROR), PHP_EOL;

    exit(0);
} catch (Throwable $exception) {
    echo json_encode([
        'ok' => false,
        'error' => $exception::class,
        'message' => $exception->getMessage(),
    ], JSON_THROW_ON_ERROR), PHP_EOL;

    exit(1);
}
PHP;
    }

    private function fundedWallet(User $user, int $balanceMinor, CurrencyCode $currency = CurrencyCode::PKR): Wallet
    {
        $wallet = $this->wallets->handle($user, $currency);
        $wallet->balance_minor = $balanceMinor;
        $wallet->save();

        return $wallet->fresh(['ledgerAccount']);
    }
}
