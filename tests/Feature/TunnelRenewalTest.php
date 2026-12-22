<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tunnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class TunnelRenewalTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected function member(int $balance = 0): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        if ($balance > 0) {
            Invoice::create([
                'user_id' => $user->id,
                'reference' => 'TOPUP-' . $user->id . '-' . Str::random(4),
                'method' => 'QRIS',
                'merchant_ref' => 'M-' . Str::random(6),
                'amount' => $balance,
                'total_amount' => $balance,
                'status' => 'PAID',
                'description' => 'Topup Saldo',
                'paid_at' => now(),
            ]);
        }

        return $user;
    }

    protected function makeTunnel(User $user, array $overrides = []): Tunnel
    {
        return Tunnel::create(array_merge([
            'user_id' => $user->id,
            'username' => 'tunnel-' . Str::lower(Str::random(6)),
            'password' => 'secret-tunnel-pass',
            'ip_server' => '10.0.0.1',
            'server' => 'sg1.mikrotikbot.com',
            'ip_tunnel' => '10.10.10.2',
            'local_addrss' => '10.10.10.1',
            'url' => 'sg1.mikrotikbot.com',
            'status' => 'aktif',
            'auto_renew' => false,
            'api' => '8728' . Str::random(6),
            'to_ports_api' => '20001',
            'winbox' => '8291' . Str::random(6),
            'to_ports_winbox' => '20002',
            'web' => '80' . Str::random(6),
            'to_ports_web' => '20003',
            'expired' => now()->addDays(10),
        ], $overrides));
    }

    public function test_renewing_active_tunnel_stacks_from_current_expiry_and_deducts_price(): void
    {
        Setting::setTunnelPrice(7500);
        $member = $this->member(10000);
        $expired = now()->addDays(10)->startOfSecond();
        $tunnel = $this->makeTunnel($member, ['expired' => $expired]);

        $response = $this->actingAs($member)->post('/tunnels/details/' . $tunnel->username . '/renew');

        $response->assertRedirect('/tunnels/details/' . $tunnel->username);
        $response->assertSessionHas('status');

        $tunnel->refresh();
        $this->assertSame('aktif', $tunnel->status);
        $this->assertTrue($tunnel->expired->equalTo($expired->copy()->addMonthNoOverflow()));

        $invoice = Invoice::where('description', 'Order Perpanjangan Tunnel')->firstOrFail();

        $this->assertDatabaseHas('invoices', [
            'user_id' => $member->id,
            'amount' => 7500,
            'total_amount' => -7500,
            'description' => 'Order Perpanjangan Tunnel',
            'status' => 'PAID',
        ]);

        $this->actingAs($member)->get('/topup/' . $invoice->reference . '/detail')
            ->assertOk()
            ->assertSee('Perpanjangan tunnel')
            ->assertSee('Perpanjangan')
            ->assertDontSee('Order Perpanjangan Tunnel')
            ->assertSee('Rp. 7.500');

        $log = ActivityLog::where('action', 'tunnel.renewed')->first();
        $this->assertNotNull($log);
        $this->assertSame('Rp. 7.500', $log->meta['biaya'] ?? null);
        $this->assertSame($tunnel->username, $log->meta['username'] ?? null);

        // Saldo: 10.000 - 7.500 = 2.500
        $this->assertSame(2500.0, $this->actingAs($member)->get('/tunnels/create')->viewData('saldo'));
    }

    public function test_renewing_expired_tunnel_extends_from_now_and_reactivates_it(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));

        $member = $this->member(5000);
        $tunnel = $this->makeTunnel($member, [
            'status' => 'nonaktif',
            'expired' => now()->subDays(5),
        ]);

        $this->actingAs($member)->post('/tunnels/details/' . $tunnel->username . '/renew')
            ->assertRedirect('/tunnels/details/' . $tunnel->username)
            ->assertSessionHas('status');

        $tunnel->refresh();
        $this->assertSame('aktif', $tunnel->status);
        $this->assertTrue($tunnel->expired->equalTo(now()->addMonthNoOverflow()));
        $this->assertTrue($tunnel->expired->isFuture());
    }

    public function test_renewal_with_insufficient_balance_fails_without_changing_tunnel(): void
    {
        Setting::setTunnelPrice(5000);
        $member = $this->member(3000);
        $expired = now()->addDays(3)->startOfSecond();
        $tunnel = $this->makeTunnel($member, ['expired' => $expired]);

        $this->actingAs($member)->post('/tunnels/details/' . $tunnel->username . '/renew')
            ->assertRedirect('/tunnels/details/' . $tunnel->username)
            ->assertSessionHas('status-error');

        $tunnel->refresh();
        $this->assertTrue($tunnel->expired->equalTo($expired));
        $this->assertSame(0, Invoice::where('description', 'Order Perpanjangan Tunnel')->count());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tunnel.renew_failed',
            'category' => 'tunnel',
            'user_id' => $member->id,
        ]);
    }

    public function test_member_cannot_renew_or_toggle_auto_renew_of_another_users_tunnel(): void
    {
        $owner = $this->member(10000);
        $other = $this->member(10000);
        $tunnel = $this->makeTunnel($owner, ['auto_renew' => false, 'expired' => now()->addDays(5)]);
        $expired = $tunnel->expired->copy();

        $this->actingAs($other)->post('/tunnels/details/' . $tunnel->username . '/renew')->assertForbidden();
        $this->actingAs($other)->patch('/tunnels/details/' . $tunnel->username . '/auto-renew')->assertForbidden();

        $tunnel->refresh();
        $this->assertFalse($tunnel->auto_renew);
        $this->assertTrue($tunnel->expired->equalTo($expired));
        $this->assertSame(0, Invoice::where('description', 'Order Perpanjangan Tunnel')->count());
    }

    public function test_owner_can_toggle_auto_renew_and_change_is_logged(): void
    {
        $member = $this->member(5000);
        $tunnel = $this->makeTunnel($member, ['auto_renew' => false]);

        $this->actingAs($member)->patch('/tunnels/details/' . $tunnel->username . '/auto-renew')
            ->assertRedirect('/tunnels/details/' . $tunnel->username)
            ->assertSessionHas('status');

        $this->assertTrue($tunnel->fresh()->auto_renew);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tunnel.auto_renew_toggled',
            'category' => 'tunnel',
            'user_id' => $member->id,
        ]);

        $this->actingAs($member)->patch('/tunnels/details/' . $tunnel->username . '/auto-renew')
            ->assertRedirect('/tunnels/details/' . $tunnel->username);

        $this->assertFalse($tunnel->fresh()->auto_renew);
    }

    public function test_create_form_saves_server_and_auto_renew_flag(): void
    {
        $this->mock(\App\Services\RouterosService::class, function ($mock) {
            $mock->shouldReceive('connect')->andReturn(true);
            $mock->shouldReceive('addTunnel')->andReturnNull();
            $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();
        });

        $member = $this->member(20000);

        $this->actingAs($member)->post('/tunnels/create', [
            'server' => 'sg1.mikrotikbot.com',
            'username' => 'tunnel-auto',
            'password' => 'rahasia123',
            'auto_renew' => '1',
        ])->assertRedirect('/tunnels');

        $tunnel = Tunnel::where('username', 'tunnel-auto')->firstOrFail();
        $this->assertTrue($tunnel->auto_renew);
        $this->assertSame('sg1.mikrotikbot.com', $tunnel->server);
        $this->assertTrue($tunnel->expired->isFuture());
    }

    public function test_create_form_without_auto_renew_defaults_to_manual_and_known_server(): void
    {
        $this->mock(\App\Services\RouterosService::class, function ($mock) {
            $mock->shouldReceive('connect')->andReturn(true);
            $mock->shouldReceive('addTunnel')->andReturnNull();
            $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
            $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();
        });

        $member = $this->member(20000);

        $this->actingAs($member)->post('/tunnels/create', [
            'server' => 'server-tidak-dikenal.test',
            'username' => 'tunnel-manual',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels');

        $manual = Tunnel::where('username', 'tunnel-manual')->firstOrFail();
        $this->assertSame('sg1.mikrotikbot.com', $manual->server);
        $this->assertFalse($manual->auto_renew);
    }

    public function test_details_and_monitoring_pages_offer_renewal_action_with_current_price(): void
    {
        Setting::setTunnelPrice(6500);
        $member = $this->member(10000);
        $tunnel = $this->makeTunnel($member, ['auto_renew' => false]);

        $this->actingAs($member)->get('/tunnels/details/' . $tunnel->username)
            ->assertOk()
            ->assertSee('Perpanjang Sekarang')
            ->assertSee('Rp. 6.500')
            ->assertSee(route('tunnels.renew', $tunnel), false)
            ->assertSee('Aktifkan Perpanjang Otomatis');

        $this->actingAs($member)->get('/tunnels/monitoring')
            ->assertOk()
            ->assertSee('Perpanjang tunnel ' . $tunnel->username)
            ->assertSee(route('tunnels.renew', $tunnel), false);
    }

    public function test_guest_cannot_trigger_renewal(): void
    {
        $member = $this->member(10000);
        $tunnel = $this->makeTunnel($member);

        $this->post('/tunnels/details/' . $tunnel->username . '/renew')
            ->assertRedirect('/login');

        $this->assertSame(0, Invoice::where('description', 'Order Perpanjangan Tunnel')->count());
    }

    public function test_process_expiry_command_auto_renews_soon_expiring_tunnel(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 00:05:00'));
        Setting::setTunnelPrice(6000);

        $member = $this->member(10000);
        $tunnel = $this->makeTunnel($member, [
            'auto_renew' => true,
            'expired' => now()->addHours(12),
        ]);

        $expected = $tunnel->expired->copy()->addMonthNoOverflow();

        $this->artisan('tunnels:process-expiry')->assertSuccessful();

        $tunnel->refresh();
        $this->assertSame('aktif', $tunnel->status);
        $this->assertTrue($tunnel->expired->equalTo($expected));
        $this->assertDatabaseHas('invoices', [
            'user_id' => $member->id,
            'amount' => 6000,
            'total_amount' => -6000,
            'description' => 'Order Perpanjangan Tunnel',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tunnel.auto_renewed',
            'category' => 'tunnel',
            'user_id' => $member->id,
        ]);
    }

    public function test_process_expiry_command_deactivates_expired_tunnels_that_could_not_be_renewed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 00:05:00'));
        Setting::setTunnelPrice(5000);

        $withSaldo = $this->member(8000);
        $autoTunnel = $this->makeTunnel($withSaldo, [
            'auto_renew' => true,
            'expired' => now()->addHours(2),
        ]);
        $expiredBefore = $autoTunnel->expired->copy();
        $expectedAuto = $expiredBefore->copy()->addMonthNoOverflow();

        $withoutSaldo = $this->member(0);
        $failedAuto = $this->makeTunnel($withoutSaldo, [
            'auto_renew' => true,
            'expired' => now()->subHours(1),
        ]);

        $manual = $this->makeTunnel($withoutSaldo, [
            'auto_renew' => false,
            'expired' => now()->subDays(2),
        ]);

        $this->artisan('tunnels:process-expiry')->assertSuccessful();

        $autoTunnel->refresh();
        $this->assertSame('aktif', $autoTunnel->status);
        $this->assertTrue($autoTunnel->expired->equalTo($expectedAuto));

        $failedAuto->refresh();
        $this->assertSame('nonaktif', $failedAuto->status);
        $this->assertTrue($failedAuto->expired->isPast());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tunnel.auto_renew_failed',
            'user_id' => $withoutSaldo->id,
        ]);

        $manual->refresh();
        $this->assertSame('nonaktif', $manual->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tunnel.expired',
            'category' => 'tunnel',
            'user_id' => $withoutSaldo->id,
        ]);

        $this->assertSame(1, Invoice::where('description', 'Order Perpanjangan Tunnel')->count());
    }

    public function test_process_expiry_command_does_not_touch_healthy_auto_renew_tunnels(): void
    {
        Setting::setTunnelPrice(5000);

        $member = $this->member(10000);
        $tunnel = $this->makeTunnel($member, [
            'auto_renew' => true,
            'expired' => now()->addDays(15),
        ]);
        $expired = $tunnel->expired->copy();

        $this->artisan('tunnels:process-expiry')->assertSuccessful();

        $tunnel->refresh();
        $this->assertTrue($tunnel->expired->equalTo($expired));
        $this->assertSame(0, Invoice::where('description', 'Order Perpanjangan Tunnel')->count());
    }

    public function test_auto_renew_status_is_visible_on_admin_and_user_tunnel_pages_and_exports(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach($role);

        $member = $this->member(10000);
        $auto = $this->makeTunnel($member, [
            'username' => 'tunnel-otomatis',
            'auto_renew' => true,
            'expired' => now()->addDays(3),
        ]);
        $manual = $this->makeTunnel($member, [
            'username' => 'tunnel-manual-flag',
            'auto_renew' => false,
            'expired' => now()->addDays(20),
        ]);

        // Admin list: header, auto badge, expiring chip, and filter.
        $this->actingAs($admin)->get('/admin/tunnels')
            ->assertOk()
            ->assertSee('Perpanjang Otomatis')
            ->assertSee('Akan Berakhir')
            ->assertSee('tunnel-otomatis');

        $filtered = $this->actingAs($admin)->get('/admin/tunnels?status=expiring');
        $filtered->assertOk()
            ->assertSee('tunnel-otomatis')
            ->assertDontSee('tunnel-manual-flag');

        // Admin CSV includes the auto-renew column and never password.
        $adminCsv = $this->actingAs($admin)->get('/admin/tunnels/export')->streamedContent();
        $this->assertStringContainsString('Perpanjang Otomatis', $adminCsv);
        $this->assertStringContainsString('tunnel-otomatis', $adminCsv);
        $this->assertStringContainsString(',Ya,', $adminCsv);
        $this->assertStringContainsString(',Tidak,', $adminCsv);
        $this->assertStringNotContainsString('secret-tunnel-pass', $adminCsv);

        // User CSV includes the auto-renew column and never password.
        $userCsv = $this->actingAs($member)->get('/tunnels/export')->streamedContent();
        $this->assertStringContainsString('Perpanjang Otomatis', $userCsv);
        $this->assertStringContainsString('tunnel-otomatis', $userCsv);
        $this->assertStringContainsString(',Ya,', $userCsv);
        $this->assertStringNotContainsString('secret-tunnel-pass', $userCsv);

        // User monitoring and list show the auto-renew indicator.
        $this->actingAs($member)->get('/tunnels/monitoring')
            ->assertOk()
            ->assertSee('Otomatis')
            ->assertSee('tunnel-otomatis');

        $this->actingAs($member)->get('/tunnels')
            ->assertOk()
            ->assertSee('Otomatis')
            ->assertSee('tunnel-otomatis');

        // Admin dashboard shows auto-renew column and summary count.
        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Perpanjang Otomatis')
            ->assertSee('1 perpanjang otomatis');

        // Expiry filter still excludes healthy manual tunnels.
        $this->assertTrue($auto->isAutoRenew());
        $this->assertFalse($manual->isAutoRenew());
    }
}
