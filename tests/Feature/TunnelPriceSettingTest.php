<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tunnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TunnelPriceSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->attach($role);

        return $user;
    }

    protected function member(int $balance = 0): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        if ($balance > 0) {
            Invoice::create([
                'user_id' => $user->id,
                'reference' => 'TOPUP-' . $user->id,
                'method' => 'QRIS',
                'merchant_ref' => 'M-' . $user->id,
                'amount' => $balance,
                'total_amount' => $balance,
                'status' => 'PAID',
                'description' => 'Topup Saldo',
                'paid_at' => now(),
            ]);
        }

        return $user;
    }

    public function test_default_price_is_used_when_no_setting_exists(): void
    {
        $this->assertSame(Setting::DEFAULT_TUNNEL_PRICE, Setting::tunnelPrice());
        $this->assertSame(5000, Setting::tunnelPrice());
    }

    public function test_non_admin_cannot_view_or_update_price_settings(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get('/admin/pengaturan')->assertForbidden();
        $this->actingAs($member)->put('/admin/pengaturan', ['tunnel_price' => 7000])->assertForbidden();

        $this->assertSame(5000, Setting::tunnelPrice());
    }

    public function test_admin_can_view_price_setting_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Pengaturan Harga')
            ->assertSee('Rp. 5.000');
    }

    public function test_admin_can_update_price_and_change_is_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/pengaturan', ['tunnel_price' => 7500])
            ->assertRedirect('/admin/pengaturan')
            ->assertSessionHas('status');

        $this->assertSame(7500, Setting::tunnelPrice());
        $this->assertDatabaseHas('settings', ['key' => 'tunnel_price', 'value' => '7500']);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.settings_updated',
            'category' => 'settings',
            'user_id' => $admin->id,
        ]);
    }

    public function test_updating_with_same_price_does_not_log_activity(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/pengaturan', ['tunnel_price' => 5000])
            ->assertRedirect('/admin/pengaturan')
            ->assertSessionHas('status');

        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_price_validation_rejects_invalid_values(): void
    {
        $admin = $this->admin();

        foreach (['', 'abc', '499', '10000001', '-100', '12.5'] as $invalid) {
            $this->actingAs($admin)->put('/admin/pengaturan', ['tunnel_price' => $invalid])
                ->assertSessionHasErrors('tunnel_price');
        }

        $this->assertSame(5000, Setting::tunnelPrice());
    }

    public function test_price_is_reflected_on_landing_create_guide_and_terms_pages(): void
    {
        Setting::setTunnelPrice(12500);

        $this->get('/')
            ->assertOk()
            ->assertSee('Rp. 12.500')
            ->assertDontSee('Rp. 5.000');

        $member = $this->member();

        $this->actingAs($member)->get('/tunnels/create')
            ->assertOk()
            ->assertSee('Rp. 12.500')
            ->assertDontSee('Rp. 5.000');

        $this->actingAs($member)->get('/panduan')
            ->assertOk()
            ->assertSee('Rp. 12.500')
            ->assertDontSee('Rp. 5.000');

        $this->actingAs($member)->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Rp. 12.500')
            ->assertDontSee('Rp. 5.000');

        $this->get('/syarat-ketentuan')
            ->assertOk()
            ->assertSee('Rp. 12.500')
            ->assertDontSee('Rp. 5.000');
    }

    public function test_member_with_balance_below_price_cannot_create_tunnel(): void
    {
        Setting::setTunnelPrice(10000);
        $member = $this->member(4000);

        $this->actingAs($member)->post('/tunnels/create', [
            'username' => 'tunnel-belum-cukup',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels/create')->assertSessionHas('status-error');

        $this->assertDatabaseCount('tunnels', 0);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'tunnel.created']);
    }

    public function test_tunnel_creation_deducts_configured_price_and_logs_it(): void
    {
        $this->mock(\App\Services\RouterosService::class, function ($mock) {
            $mock->shouldReceive('connect')->andReturn(true);
            $mock->shouldReceive('addTunnel')->andReturnNull();
            $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();
        });

        Setting::setTunnelPrice(12500);
        $member = $this->member(20000);

        $response = $this->actingAs($member)->post('/tunnels/create', [
            'username' => 'tunnel-baru-harga',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/tunnels');

        $this->assertDatabaseCount('tunnels', 1);
        $this->assertDatabaseHas('invoices', [
            'user_id' => $member->id,
            'total_amount' => -12500,
            'amount' => 12500,
            'description' => 'Order Layanan Tunnel',
        ]);

        $log = \App\Models\ActivityLog::where('action', 'tunnel.created')->first();
        $this->assertNotNull($log);
        $this->assertSame('Rp. 12.500', $log->meta['biaya'] ?? null);
    }

    public function test_create_form_lists_servers_from_config(): void
    {
        config()->set('tunnel.servers', [
            ['label' => 'VPS-1', 'host' => '187.77.113.180', 'ip' => '187.77.113.180'],
            ['label' => 'SG-1', 'host' => 'sg1.mikrotikbot.com', 'ip' => '103.186.32.12'],
        ]);

        $member = $this->member();

        $this->actingAs($member)->get('/tunnels/create')
            ->assertOk()
            ->assertSee('value="187.77.113.180"', false)
            ->assertSee('VPS-1')
            ->assertSee('value="sg1.mikrotikbot.com"', false)
            ->assertSee('SG-1')
            ->assertDontSee('ID-1 (FULL)');
    }

    public function test_tunnel_creation_uses_selected_configured_server(): void
    {
        config()->set('tunnel.servers', [
            ['label' => 'VPS-1', 'host' => '187.77.113.180', 'ip' => '203.0.113.10'],
            ['label' => 'SG-1', 'host' => 'sg1.mikrotikbot.com', 'ip' => '103.186.32.12'],
        ]);

        $this->mock(\App\Services\RouterosService::class, function ($mock) {
            $mock->shouldReceive('connect')->andReturn(true);
            $mock->shouldReceive('addTunnel')->andReturnNull();
            $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();
        });

        $member = $this->member(20000);

        $this->actingAs($member)->post('/tunnels/create', [
            'server' => '187.77.113.180',
            'username' => 'tunnel-vps',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels');

        $tunnel = Tunnel::where('username', 'tunnel-vps')->firstOrFail();
        $this->assertSame('187.77.113.180', $tunnel->server);
        $this->assertSame('203.0.113.10', $tunnel->ip_server);
        $this->assertSame('187.77.113.180', $tunnel->url);
        $this->assertStringContainsString('connect-to="187.77.113.180"', $tunnel->l2tpScript());
    }
}
