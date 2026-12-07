<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_cannot_access_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_view_dashboard_and_key_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.wallets.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ledger-accounts.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transactions.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.ledger-entries.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reversals.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reconciliations.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk();
    }

    public function test_admin_login_rejects_regular_users_and_accepts_admin(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('admin.login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.login',
            'actor_user_id' => $admin->id,
        ]);
    }

    public function test_audit_logger_persists_events(): void
    {
        $admin = User::factory()->admin()->create();

        app(AuditLogger::class)->log('test.event', $admin, User::class, $admin->id, ['ok' => true]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'test.event',
            'actor_user_id' => $admin->id,
            'entity_id' => $admin->id,
        ]);
    }
}
