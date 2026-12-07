<?php

namespace Tests\Feature;

use App\Enums\CurrencyCode;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Transfers\TransferMoneyCommand;
use App\Services\Transfers\TransferMoneyService;
use App\Services\Wallets\CreateWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_cannot_self_promote_to_admin(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
            'role' => 'admin',
        ]);

        $response->assertCreated();

        $user = User::query()->where('email', 'hacker@example.com')->firstOrFail();
        $this->assertSame(UserRole::User, $user->role);
    }

    public function test_balance_minor_is_not_mass_assignable(): void
    {
        $user = User::factory()->create();

        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'currency' => CurrencyCode::PKR,
            'status' => 'active',
            'balance_minor' => 999_999,
        ]);

        $this->assertSame(0, $wallet->fresh()->balance_minor);
    }

    public function test_transfer_writes_audit_log(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();

        $from = app(CreateWalletService::class)->handle($ali, CurrencyCode::PKR);
        $to = app(CreateWalletService::class)->handle($ahmed, CurrencyCode::PKR);
        $from->balance_minor = 50_000;
        $from->save();

        app(TransferMoneyService::class)->handle(new TransferMoneyCommand(
            actor: $ali,
            fromWalletId: $from->id,
            toWalletId: $to->id,
            amountMinor: 10_000,
        ));

        $this->assertTrue(
            AuditLog::query()->where('action', 'transfer.completed')->where('actor_user_id', $ali->id)->exists()
        );
        $this->assertTrue(
            AuditLog::query()->where('action', 'wallet.created')->exists()
        );
    }

    public function test_user_cannot_transfer_from_someone_elses_wallet(): void
    {
        $ali = User::factory()->create();
        $ahmed = User::factory()->create();
        $from = app(CreateWalletService::class)->handle($ali, CurrencyCode::PKR);
        $to = app(CreateWalletService::class)->handle($ahmed, CurrencyCode::PKR);
        $from->balance_minor = 20_000;
        $from->save();

        Sanctum::actingAs($ahmed);
        $this->postJson('/api/transfers', [
            'from_wallet_id' => $from->id,
            'to_wallet_id' => $to->id,
            'amount_minor' => 1000,
        ])->assertStatus(403);
    }
}
