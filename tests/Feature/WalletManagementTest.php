<?php

namespace Tests\Feature;

use Laravel\Sanctum\Sanctum;
use App\Enums\CurrencyCode;
use App\Enums\LedgerAccountStatus;
use App\Enums\LedgerAccountType;
use App\Enums\WalletStatus;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_wallet_with_zero_balance_and_ledger_account(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user); $response = $this->postJson('/api/wallets', [
            'currency' => 'PKR',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.currency', 'PKR')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.balance_minor', 0)
            ->assertJsonPath('data.ledger_account.type', 'liability')
            ->assertJsonPath('data.ledger_account.status', 'active');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'currency' => 'PKR',
            'balance_minor' => 0,
            'status' => 'active',
        ]);

        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('ledger_accounts', [
            'wallet_id' => $wallet->id,
            'type' => LedgerAccountType::Liability->value,
            'currency' => 'PKR',
            'status' => LedgerAccountStatus::Active->value,
            'code' => 'WALLET-'.$wallet->id.'-PKR',
        ]);
    }

    public function test_duplicate_wallet_for_same_currency_is_rejected(): void
    {
        $user = User::factory()->create();
        app(CreateWalletService::class)->handle($user, CurrencyCode::PKR);

        Sanctum::actingAs($user); $response = $this->postJson('/api/wallets', [
            'currency' => 'PKR',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'A PKR wallet already exists for this user.');
    }

    public function test_user_can_list_only_own_wallets(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();

        app(CreateWalletService::class)->handle($ali, CurrencyCode::PKR);
        app(CreateWalletService::class)->handle($ahmed, CurrencyCode::PKR);

        Sanctum::actingAs($ali); $response = $this->getJson('/api/wallets');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($ali->id, $response->json('data.0.user_id'));
    }

    public function test_user_cannot_view_another_users_wallet(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $ahmedWallet = app(CreateWalletService::class)->handle($ahmed, CurrencyCode::PKR);

        Sanctum::actingAs($ali);
            $this->getJson('/api/wallets/'.$ahmedWallet->id)
            ->assertForbidden();

        Sanctum::actingAs($ali);
            $this->getJson('/api/wallets/'.$ahmedWallet->id.'/balance')
            ->assertForbidden();
    }

    public function test_owner_can_read_wallet_balance(): void
    {
        $user = User::factory()->create();
        $wallet = app(CreateWalletService::class)->handle($user, CurrencyCode::PKR);
        $wallet->balance_minor = 250050;
        $wallet->save();

        Sanctum::actingAs($user);
            $this->getJson('/api/wallets/'.$wallet->id.'/balance')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.wallet_id', $wallet->id)
            ->assertJsonPath('data.currency', 'PKR')
            ->assertJsonPath('data.balance_minor', 250050)
            ->assertJsonPath('data.balance_major', '2500.50');
    }

    public function test_owner_can_suspend_and_reactivate_wallet(): void
    {
        $user = User::factory()->create();
        $wallet = app(CreateWalletService::class)->handle($user, CurrencyCode::PKR);

        Sanctum::actingAs($user);
            $this->patchJson('/api/wallets/'.$wallet->id.'/status', ['status' => 'suspended'])
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended')
            ->assertJsonPath('data.ledger_account.status', 'suspended');

        Sanctum::actingAs($user);
            $this->patchJson('/api/wallets/'.$wallet->id.'/status', ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.ledger_account.status', 'active');
    }

    public function test_closed_wallet_cannot_be_reopened(): void
    {
        $user = User::factory()->create();
        $wallet = app(CreateWalletService::class)->handle($user, CurrencyCode::PKR);

        Sanctum::actingAs($user);
            $this->patchJson('/api/wallets/'.$wallet->id.'/status', ['status' => 'closed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        Sanctum::actingAs($user);
            $this->patchJson('/api/wallets/'.$wallet->id.'/status', ['status' => 'active'])
            ->assertStatus(422);
    }

    public function test_user_cannot_change_another_users_wallet_status(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $ahmedWallet = app(CreateWalletService::class)->handle($ahmed, CurrencyCode::PKR);

        Sanctum::actingAs($ali);
            $this->patchJson('/api/wallets/'.$ahmedWallet->id.'/status', ['status' => 'suspended'])
            ->assertForbidden();
    }

    public function test_mass_assignment_cannot_set_balance_minor(): void
    {
        $user = User::factory()->create();

        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'currency' => CurrencyCode::PKR,
            'status' => WalletStatus::Active,
            'balance_minor' => 999999,
        ]);

        $this->assertSame(0, $wallet->fresh()->balance_minor);
    }

    public function test_guest_cannot_manage_wallets(): void
    {
        $this->postJson('/api/wallets', ['currency' => 'PKR'])->assertUnauthorized();
        $this->getJson('/api/wallets')->assertUnauthorized();
    }
}
