<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Tunnel;
use App\Models\User;
use App\Services\RouterosService;
use App\Support\TunnelPackages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class TunnelProfileSyncTest extends TestCase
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
            ['label' => 'Hemat', 'profile' => 'hemat', 'price' => 3000, 'description' => '2 Mbps', 'rate_limit' => '3M/3M'],
            ['label' => 'Premium', 'profile' => 'premium', 'price' => 10000, 'description' => '10 Mbps', 'rate_limit' => '10M/10M'],
        ]);
    }

    public function test_tunnel_packages_normalizes_config_and_deduplicates_profiles(): void
    {
        config()->set('tunnel.packages', [
            'bukan-array',
            ['label' => '', 'profile' => 'kosong'],
            ['label' => 'Hemat', 'profile' => 'hemat', 'price' => 3000, 'description' => ' 2 Mbps ', 'rate_limit' => ' 3M/3M '],
            ['label' => 'Hemat Duplikat', 'profile' => 'hemat', 'price' => 9999],
            ['label' => 'Global', 'profile' => 'default', 'price' => null],
            ['label' => 'Invalid Price', 'profile' => 'invalid', 'price' => -100],
        ]);

        $packages = TunnelPackages::all();

        $this->assertCount(3, $packages);
        $this->assertSame([
            'label' => 'Hemat',
            'profile' => 'hemat',
            'price' => 3000,
            'description' => '2 Mbps',
            'rate_limit' => '3M/3M',
        ], $packages[0]);
        $this->assertNull($packages[1]['price']);
        $this->assertSame('', $packages[1]['rate_limit']);
        $this->assertNull($packages[2]['price']);
        $this->assertSame('hemat', TunnelPackages::default()['profile']);
        $this->assertNull(TunnelPackages::find('tidak-ada'));
        $this->assertSame('Hemat', TunnelPackages::label('hemat'));
        $this->assertSame('tidak-ada', TunnelPackages::label('tidak-ada'));
    }

    public function test_empty_package_config_falls_back_to_standar_default_profile(): void
    {
        config()->set('tunnel.packages', []);

        $this->assertSame([[
            'label' => 'Standar',
            'profile' => 'default',
            'price' => null,
            'description' => '',
            'rate_limit' => '',
        ]], TunnelPackages::all());
    }

    public function test_create_form_shows_rate_limit_and_defaults_first_package(): void
    {
        $this->setPackages();
        $member = $this->member();

        $this->actingAs($member)->get('/tunnels/create')
            ->assertOk()
            ->assertSee('3M/3M')
            ->assertSee('10M/10M')
            ->assertSee('value="hemat" data-price="3000"', false)
            ->assertSee('selected', false);
    }

    public function test_store_rolls_back_database_and_reports_routeros_profile_failure(): void
    {
        $this->setPackages();
        $member = $this->member(20000);

        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);
        $mock->shouldReceive('addTunnel')
            ->once()
            ->andThrow(new RuntimeException('PPP profile "premium" belum tersedia di RouterOS.'));
        $mock->shouldReceive('removeTunnelArtifacts')
            ->once()
            ->with('tunnel-gagal-profile', [], false, 'l2tp');
        $this->app->instance(RouterosService::class, $mock);

        $this->actingAs($member)->post('/tunnels/create', [
            'package' => 'premium',
            'username' => 'tunnel-gagal-profile',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels/create')
            ->assertSessionHas('status-error', fn ($message) => str_contains($message, 'premium') && str_contains($message, 'Saldo tidak dipotong'));

        $this->assertDatabaseMissing('tunnels', ['username' => 'tunnel-gagal-profile']);
        $this->assertSame(0, Invoice::where('description', 'Order Layanan Tunnel')->count());
        $this->assertSame(20000.0, $this->actingAs($member)->get('/tunnels/create')->viewData('saldo'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'tunnel.create_failed']);
    }

    public function test_store_cleans_up_created_routeros_artifacts_when_nat_fails(): void
    {
        $this->setPackages();
        $member = $this->member(20000);

        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);
        $mock->shouldReceive('addTunnel')->once()->andReturnNull();
        $mock->shouldReceive('addFirewallNatApi')
            ->once()
            ->andThrow(new RuntimeException('RouterOS: NAT API gagal'));
        $mock->shouldReceive('removeTunnelArtifacts')
            ->once()
            ->with('tunnel-gagal-nat', [], true, 'l2tp');
        $this->app->instance(RouterosService::class, $mock);

        $this->actingAs($member)->post('/tunnels/create', [
            'package' => 'hemat',
            'username' => 'tunnel-gagal-nat',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels/create')
            ->assertSessionHas('status-error', fn ($message) => str_contains($message, 'NAT API gagal'));

        $this->assertDatabaseMissing('tunnels', ['username' => 'tunnel-gagal-nat']);
        $this->assertSame(0, Invoice::where('description', 'Order Layanan Tunnel')->count());
    }

    public function test_sync_profiles_command_syncs_configured_packages(): void
    {
        $this->setPackages();

        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);
        $mock->shouldReceive('syncProfiles')
            ->twice()
            ->andReturnUsing(function (array $packages) {
                return [
                    'created' => [$packages[0]['profile']],
                    'updated' => [],
                    'unchanged' => [],
                ];
            });
        $this->app->instance(RouterosService::class, $mock);

        $this->artisan('tunnels:sync-profiles')
            ->expectsOutputToContain('Dibuat   : hemat')
            ->expectsOutputToContain('Dibuat   : premium')
            ->expectsOutputToContain('2 dibuat, 0 diperbarui, 0 tidak berubah, 0 gagal')
            ->assertSuccessful();
    }

    public function test_sync_profiles_command_fails_when_routeros_unreachable(): void
    {
        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(false);
        $mock->shouldNotReceive('syncProfiles');
        $this->app->instance(RouterosService::class, $mock);

        $this->artisan('tunnels:sync-profiles')
            ->expectsOutputToContain('tidak dapat dihubungi')
            ->assertFailed();
    }

    public function test_routeros_service_syncs_profiles_idempotently(): void
    {
        $client = Mockery::mock(\RouterOS\Client::class);
        $responses = [
            ['!done'],
            ['!done'],
            ['!re', '=.id=*2', '=name=premium', '=local-address=10.10.0.1', '=remote-address=tunnel-pool', '=change-tcp-mss=yes', '=rate-limit=5M/5M', '!done'],
            ['!done'],
            ['!re', '=.id=*1', '=name=default', '=local-address=10.10.0.1', '=remote-address=tunnel-pool', '=change-tcp-mss=yes', '=rate-limit=5M/5M', '!done'],
        ];
        $queries = [];

        $client->shouldReceive('query')->andReturnUsing(function ($endpoint) use (&$queries, $client) {
            $queries[] = $endpoint instanceof \RouterOS\Query ? $endpoint->getQuery() : [$endpoint];

            return $client;
        });
        $client->shouldReceive('read')->with(false)->andReturnUsing(function () use (&$responses) {
            return array_shift($responses);
        });

        $service = new class($client) extends RouterosService {
            public function __construct(private \RouterOS\Client $fakeClient)
            {
            }

            public function client(): \RouterOS\Client
            {
                return $this->fakeClient;
            }
        };

        $packages = [
            ['label' => 'Hemat', 'profile' => 'hemat', 'rate_limit' => '3M/3M'],
            ['label' => 'Premium', 'profile' => 'premium', 'rate_limit' => '10M/10M'],
            ['label' => 'Standar', 'profile' => 'default', 'rate_limit' => '5M/5M'],
        ];

        $result = $service->syncProfiles($packages);

        $this->assertSame(['hemat'], $result['created']);
        $this->assertSame(['premium'], $result['updated']);
        $this->assertSame(['default'], $result['unchanged']);

        $this->assertCount(5, $queries);
        $this->assertSame('/ppp/profile/print', $queries[0][0]);
        $this->assertContains('?name=hemat', $queries[0]);
        $this->assertSame('/ppp/profile/add', $queries[1][0]);
        $this->assertContains('=name=hemat', $queries[1]);
        $this->assertContains('=rate-limit=3M/3M', $queries[1]);
        $this->assertContains('=local-address=10.10.0.1', $queries[1]);
        $this->assertContains('=remote-address=tunnel-pool', $queries[1]);
        $this->assertSame('/ppp/profile/set', $queries[3][0]);
        $this->assertContains('=.id=*2', $queries[3]);
        $this->assertContains('=rate-limit=10M/10M', $queries[3]);
    }

    public function test_routeros_add_tunnel_rejects_missing_profile_before_creating_secret(): void
    {
        $client = Mockery::mock(\RouterOS\Client::class);
        $client->shouldReceive('query')
            ->once()
            ->with(Mockery::on(fn ($query) => $query instanceof \RouterOS\Query
                && $query->getQuery()[0] === '/ppp/profile/print'
                && in_array('?name=premium', $query->getQuery(), true)))
            ->andReturn($client);
        $client->shouldReceive('read')->once()->with(false)->andReturn(['!done']);

        $service = new class($client) extends RouterosService {
            public function __construct(private \RouterOS\Client $fakeClient)
            {
            }

            public function client(): \RouterOS\Client
            {
                return $this->fakeClient;
            }
        };

        try {
            $service->addTunnel('tunnel-x', 'rahasia123', '10.10.0.1', '10.10.0.40', 'premium');
            $this->fail('addTunnel seharusnya gagal untuk profile yang tidak ada.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('PPP profile "premium" belum tersedia', $e->getMessage());
            $this->assertStringContainsString('tunnels:sync-profiles', $e->getMessage());
        }
    }
}
