<?php

namespace Tests\Feature;

use Laravel\Sanctum\Sanctum;
use App\Enums\CurrencyCode;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_list_and_view_transactions_and_entries(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = $this->fundedWallet($ali, 500_000);
        $to = $this->fundedWallet($ahmed, 0);

        $transfer = app(TransferMoneyService::class)->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 25_000,
            description: 'History check',
        ));

        $txnId = $transfer->ledgerTransaction->id;

        Sanctum::actingAs($ali); $list = $this->getJson('/api/transactions');
        $list->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $txnId);

        Sanctum::actingAs($ali); $show = $this->getJson('/api/transactions/'.$txnId);
        $show->assertOk()
            ->assertJsonPath('data.id', $txnId)
            ->assertJsonPath('data.is_reversed', false)
            ->assertJsonStructure(['data' => ['entries']]);

        Sanctum::actingAs($ali); $entries = $this->getJson('/api/transactions/'.$txnId.'/entries');
        $entries->assertOk();
        $this->assertGreaterThanOrEqual(2, count($entries->json('data')));

        $entryId = $entries->json('data.0.id');
        Sanctum::actingAs($ali);
            $this->getJson('/api/ledger-entries/'.$entryId)
            ->assertOk()
            ->assertJsonPath('data.id', $entryId);
    }

    public function test_non_participant_cannot_view_transaction(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $stranger = User::factory()->create();
        $from = $this->fundedWallet($ali, 100_000);
        $to = $this->fundedWallet($ahmed, 0);

        $transfer = app(TransferMoneyService::class)->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 10_000,
        ));

        Sanctum::actingAs($stranger);
            $this->getJson('/api/transactions/'.$transfer->ledgerTransaction->id)
            ->assertForbidden();
    }

    private function fundedWallet(User $user, int $balanceMinor): Wallet
    {
        $wallet = app(CreateWalletService::class)->handle($user, CurrencyCode::PKR);
        $wallet->balance_minor = $balanceMinor;
        $wallet->save();

        return $wallet->fresh(['ledgerAccount']);
    }
}
