<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tunnel;
use App\Models\User;
use App\Services\RouterosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TunnelPackageTest extends TestCase
{
    use RefreshDatabase;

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

    protected function setPackages(): void
    {
        config()->set('tunnel.packages', [
            ['label' => 'Hemat', 'profile' => 'hemat', 'price' => 3000, 'description' => '2 Mbps'],
            ['label' => 'Standar', 'profile' => 'default', 'price' => 5000, 'description' => '5 Mbps'],
            ['label' => 'Premium', 'profile' => 'premium', 'price' => 10000, 'description' => '10 Mbps'],
        ]);
    }

    protected function mockRouteros(array $expectedProfile = []): void
    {
        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);

        $addTunnel = $mock->shouldReceive('addTunnel');
        if ($expectedProfile !== []) {
            $addTunnel->withArgs(function ($name, $pass, $local, $remote, $profile) use ($expectedProfile) {
                return $profile === $expectedProfile[0];
            })->andReturnNull();
        } else {
            $addTunnel->andReturnNull();
        }

        $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
        $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
        $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();

        $this->app->instance(RouterosService::class, $mock);
    }

    public function test_create_form_lists_packages_from_config(): void
    {
        $this->setPackages();

        $member = $this->member();

        $response = $this->actingAs($member)->get('/tunnels/create');
        $response->assertOk()
            ->assertSee('value="hemat"', false)
            ->assertSee('value="default"', false)
            ->assertSee('value="premium"', false)
            ->assertSee('Hemat')
            ->assertSee('Premium')
            ->assertSee('Rp. 3.000')
            ->assertSee('Rp. 10.000');

        preg_match_all('/<option value="(hemat|default|premium)"[^>]*?\bselected\b/s', $response->getContent(), $selected);
        $this->assertSame(['hemat'], $selected[1]);
    }

    public function test_tunnel_creation_uses_selected_package_profile_and_price(): void
    {
        $this->setPackages();
        $this->mockRouteros(['premium']);

        Setting::setTunnelPrice(5000);
        $member = $this->member(20000);

        $this->actingAs($member)->post('/tunnels/create', [
            'server' => 'sg1.mikrotikbot.com',
            'package' => 'premium',
            'username' => 'tunnel-premium',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels');

        $tunnel = Tunnel::where('username', 'tunnel-premium')->firstOrFail();
        $this->assertSame('premium', $tunnel->profile);
        $this->assertSame('Premium', $tunnel->packageLabel());

        $this->assertDatabaseHas('invoices', [
            'user_id' => $member->id,
            'amount' => 10000,
            'total_amount' => -10000,
            'description' => 'Order Layanan Tunnel',
        ]);

        // Saldo 20.000 - 10.000 = 10.000
        $this->assertSame(10000.0, $this->actingAs($member)->get('/tunnels/create')->viewData('saldo'));

        $this->actingAs($member)->get('/tunnels/details/' . $tunnel->username)
            ->assertOk()
            ->assertSee('Premium')
            ->assertSee('premium')
            ->assertSee('Rp. 10.000');
    }

    public function test_tunnel_creation_defaults_to_first_package_and_rejects_unknown_package(): void
    {
        $this->setPackages();
        $this->mockRouteros(['hemat']);

        $member = $this->member(20000);

        $this->actingAs($member)->post('/tunnels/create', [
            'username' => 'tunnel-default-package',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels');

        $tunnel = Tunnel::where('username', 'tunnel-default-package')->firstOrFail();
        $this->assertSame('hemat', $tunnel->profile);

        $this->actingAs($member)->post('/tunnels/create', [
            'package' => 'tidak-ada',
            'username' => 'tunnel-paket-aneh',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('package');

        $this->assertDatabaseMissing('tunnels', ['username' => 'tunnel-paket-aneh']);
    }

    public function test_package_without_price_falls_back_to_global_setting(): void
    {
        config()->set('tunnel.packages', [
            ['label' => 'Standar', 'profile' => 'default', 'price' => null, 'description' => ''],
        ]);
        $this->mockRouteros(['default']);

        Setting::setTunnelPrice(7500);
        $member = $this->member(10000);

        $this->actingAs($member)->post('/tunnels/create', [
            'package' => 'default',
            'username' => 'tunnel-harga-global',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels');

        $this->assertDatabaseHas('invoices', [
            'user_id' => $member->id,
            'amount' => 7500,
            'total_amount' => -7500,
        ]);
    }

    public function test_renewal_uses_package_price_and_logs_balance(): void
    {
        $this->setPackages();
        Setting::setTunnelPrice(5000);

        $member = $this->member(9000);
        $tunnel = Tunnel::create([
            'user_id' => $member->id,
            'username' => 'tunnel-hemat',
            'password' => 'rahasia123',
            'ip_server' => '10.0.0.1',
            'server' => 'sg1.mikrotikbot.com',
            'profile' => 'hemat',
            'ip_tunnel' => '10.10.10.2',
            'local_addrss' => '10.10.10.1',
            'url' => 'sg1.mikrotikbot.com',
            'status' => 'aktif',
            'auto_renew' => false,
            'api' => '1111',
            'to_ports_api' => '8728',
            'winbox' => '3333',
            'to_ports_winbox' => '8291',
            'web' => '5555',
            'to_ports_web' => '80',
            'expired' => now()->addDays(10),
        ]);

        $this->actingAs($member)->post('/tunnels/details/' . $tunnel->username . '/renew')
            ->assertRedirect('/tunnels/details/' . $tunnel->username)
            ->assertSessionHas('status');

        $this->assertDatabaseHas('invoices', [
            'user_id' => $member->id,
            'amount' => 3000,
            'total_amount' => -3000,
            'description' => 'Order Perpanjangan Tunnel',
        ]);

        $this->assertSame(6000.0, $this->actingAs($member)->get('/tunnels/create')->viewData('saldo'));
    }

    public function test_package_is_included_in_exports(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->roles()->attach($role);

        $owner = $this->member(10000);
        Tunnel::create([
            'user_id' => $owner->id,
            'username' => 'tunnel-export-paket',
            'password' => 'rahasia123',
            'ip_server' => '10.0.0.1',
            'server' => 'sg1.mikrotikbot.com',
            'profile' => 'premium',
            'ip_tunnel' => '10.10.10.2',
            'local_addrss' => '10.10.10.1',
            'url' => 'sg1.mikrotikbot.com',
            'status' => 'aktif',
            'auto_renew' => false,
            'api' => '1112',
            'to_ports_api' => '8728',
            'winbox' => '3334',
            'to_ports_winbox' => '8291',
            'web' => '5556',
            'to_ports_web' => '80',
            'expired' => now()->addDays(10),
        ]);

        $userCsv = $this->actingAs($owner)->get('/tunnels/export')->streamedContent();
        $this->assertStringContainsString('Paket', $userCsv);
        $this->assertStringContainsString('premium', $userCsv);

        $adminCsv = $this->actingAs($admin)->get('/admin/tunnels/export')->streamedContent();
        $this->assertStringContainsString('Paket', $adminCsv);
        $this->assertStringContainsString('premium', $adminCsv);
    }
}
