<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Tunnel;
use App\Models\User;
use App\Services\RouterosService;
use App\Support\TunnelProtocols;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TunnelProtocolTest extends TestCase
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

    public function test_protocol_catalog_lists_all_supported_protocols_with_transport_and_port(): void
    {
        $protocols = TunnelProtocols::all();
        $keys = array_column($protocols, 'key');

        $this->assertSame(['l2tp', 'pptp', 'sstp', 'openvpn', 'wireguard'], $keys);

        $byKey = [];
        foreach ($protocols as $protocol) {
            $byKey[$protocol['key']] = $protocol;
        }

        $this->assertSame(1701, $byKey['l2tp']['port']);
        $this->assertSame(1723, $byKey['pptp']['port']);
        $this->assertSame('TCP + GRE', $byKey['pptp']['transport']);
        $this->assertSame(4443, $byKey['sstp']['port']);
        $this->assertSame('TCP / TLS', $byKey['sstp']['transport']);
        $this->assertSame(1194, $byKey['openvpn']['port']);
        $this->assertSame(51820, $byKey['wireguard']['port']);
        $this->assertSame('l2tp', TunnelProtocols::defaultKey());

        foreach ($protocols as $protocol) {
            $this->assertNotSame('', $protocol['description']);
        }
    }

    public function test_generate_port_uses_service_specific_ranges(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $api = (int) generatePort(4, 'api');
            $winbox = (int) generatePort(4, 'winbox');
            $web = (int) generatePort(4, 'web');

            $this->assertGreaterThanOrEqual(1111, $api);
            $this->assertLessThanOrEqual(2222, $api);
            $this->assertGreaterThanOrEqual(3333, $winbox);
            $this->assertLessThanOrEqual(4444, $winbox);
            $this->assertGreaterThanOrEqual(5555, $web);
            $this->assertLessThanOrEqual(6666, $web);
        }
    }

    public function test_reserved_ports_cover_all_protocol_ports(): void
    {
        $this->assertSame([1701, 1723, 4443, 1194, 51820], TunnelProtocols::reservedPorts());
    }

    public function test_generate_port_rejects_unknown_type(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        generatePort(4, 'unknown');
    }

    public function test_protocol_ports_can_be_overridden_via_config(): void
    {
        config()->set('tunnel.protocols', [
            ['key' => 'l2tp', 'label' => 'L2TP', 'port' => 1702, 'transport' => 'UDP'],
            ['key' => 'wireguard', 'label' => 'WireGuard', 'port' => 51821, 'transport' => 'UDP'],
            ['key' => 'invalid', 'label' => 'X', 'port' => 1234],
        ]);

        $this->assertSame(['l2tp', 'wireguard'], TunnelProtocols::keys());
        $this->assertSame(1702, TunnelProtocols::port('l2tp'));
        $this->assertSame(51821, TunnelProtocols::port('wireguard'));
        $this->assertNull(TunnelProtocols::find('invalid'));
        $this->assertSame('L2TP', TunnelProtocols::label('l2tp'));
        $this->assertSame('WireGuard', TunnelProtocols::label('wireguard'));
        $this->assertNull(TunnelProtocols::service('wireguard'));
        $this->assertSame('ovpn', TunnelProtocols::service('openvpn'));
    }

    public function test_wireguard_keypair_uses_libsodium_and_returns_base64_32_byte_keys(): void
    {
        $pair = TunnelProtocols::generateWireguardKeypair();

        $this->assertSame(32, strlen(base64_decode($pair['private'], true)));
        $this->assertSame(32, strlen(base64_decode($pair['public'], true)));
        $this->assertNotSame($pair['private'], $pair['public']);
    }

    public function test_create_form_shows_protocol_selector_with_default_first(): void
    {
        $member = $this->member();

        $response = $this->actingAs($member)->get('/tunnels/create');

        $response->assertOk();
        foreach (['l2tp', 'pptp', 'sstp', 'openvpn', 'wireguard'] as $key) {
            $response->assertSee('value="' . $key . '"', false);
        }
        $response->assertSee('Protokol VPN');
        $response->assertSee('WireGuard');

        preg_match_all('/<option value="(l2tp|pptp|sstp|openvpn|wireguard)"[^>]*?\bselected\b/s', $response->getContent(), $selected);
        $this->assertSame(['l2tp'], $selected[1]);
    }

    public function test_tunnel_creation_persists_selected_protocol_and_passes_it_to_routeros(): void
    {
        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);
        $mock->shouldReceive('addTunnel')
            ->once()
            ->withArgs(function ($name, $pass, $local, $remote, $profile, $protocol = null, $wgPublicKey = null) {
                return $name === 'tunnel-pptp'
                    && $profile === 'default'
                    && $protocol === 'pptp'
                    && $wgPublicKey === null;
            })
            ->andReturnNull();
        $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
        $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
        $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();
        $this->app->instance(RouterosService::class, $mock);

        $member = $this->member(10000);

        $this->actingAs($member)->post('/tunnels/create', [
            'protocol' => 'pptp',
            'username' => 'tunnel-pptp',
            'password' => 'rahasia123',
        ])->assertRedirect('/tunnels');

        $tunnel = Tunnel::where('username', 'tunnel-pptp')->firstOrFail();
        $this->assertSame('pptp', $tunnel->protocol);
        $this->assertSame('pptp', $tunnel->protocolKey());
        $this->assertSame('PPTP', $tunnel->protocolLabel());
        $this->assertGreaterThanOrEqual(1111, (int) $tunnel->api);
        $this->assertLessThanOrEqual(2222, (int) $tunnel->api);
        $this->assertGreaterThanOrEqual(3333, (int) $tunnel->winbox);
        $this->assertLessThanOrEqual(4444, (int) $tunnel->winbox);
        $this->assertGreaterThanOrEqual(5555, (int) $tunnel->web);
        $this->assertLessThanOrEqual(6666, (int) $tunnel->web);

        $this->actingAs($member)->get('/tunnels/details/tunnel-pptp')
            ->assertOk()
            ->assertSee('Script PPTP')
            ->assertSee('/interface pptp-client add');
    }

    public function test_tunnel_creation_rejects_unknown_protocol(): void
    {
        $member = $this->member(10000);

        $this->actingAs($member)->post('/tunnels/create', [
            'protocol' => 'ikev2',
            'username' => 'tunnel-protokol-aneh',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('protocol');

        $this->assertDatabaseMissing('tunnels', ['username' => 'tunnel-protokol-aneh']);
    }

    public function test_wireguard_tunnel_creation_generates_keys_and_stores_server_public_key(): void
    {
        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);
        $mock->shouldReceive('addTunnel')
            ->once()
            ->withArgs(function ($name, $pass, $local, $remote, $profile, $protocol = null, $wgPublicKey = null) {
                return $name === 'tunnel-wg'
                    && $protocol === 'wireguard'
                    && is_string($wgPublicKey)
                    && strlen(base64_decode($wgPublicKey, true)) === 32;
            })
            ->andReturn('SERVER-PUBKEY-BASE64');
        $mock->shouldReceive('addFirewallNatApi')->andReturnNull();
        $mock->shouldReceive('addFirewallNatWinbox')->andReturnNull();
        $mock->shouldReceive('addFirewallNatWeb')->andReturnNull();
        $this->app->instance(RouterosService::class, $mock);

        $member = $this->member(10000);

        $this->actingAs($member)->post('/tunnels/create', [
            'protocol' => 'wireguard',
            'username' => 'tunnel-wg',
        ])->assertRedirect('/tunnels');

        $tunnel = Tunnel::where('username', 'tunnel-wg')->firstOrFail();
        $this->assertSame('wireguard', $tunnel->protocol);
        $this->assertSame('wireguard', $tunnel->protocolKey());
        $this->assertSame('SERVER-PUBKEY-BASE64', $tunnel->wg_server_public_key);
        $this->assertNotEmpty($tunnel->wg_private_key);
        $this->assertNotEmpty($tunnel->wg_public_key);
        $this->assertSame(32, strlen(base64_decode($tunnel->wg_private_key, true)));
        $this->assertSame(32, strlen(base64_decode($tunnel->wg_public_key, true)));

        $script = $tunnel->clientScript();
        $this->assertStringContainsString('/interface wireguard add name="wg-tunnel-wg"', $script);
        $this->assertStringContainsString('private-key="' . $tunnel->wg_private_key . '"', $script);
        $this->assertStringContainsString('public-key="SERVER-PUBKEY-BASE64"', $script);
        $this->assertStringContainsString('endpoint-address="sg1.mikrotikbot.com"', $script);
        $this->assertStringContainsString('endpoint-port=51820', $script);
        $this->assertStringContainsString('/ip route add dst-address=10.10.0.0/24', $script);

        $this->actingAs($member)->get('/tunnels/details/tunnel-wg')
            ->assertOk()
            ->assertSee('Public Key Server')
            ->assertSee('SERVER-PUBKEY-BASE64')
            ->assertSee('Script WireGuard');
    }

    public function test_client_scripts_are_generated_per_protocol(): void
    {
        $base = [
            'username' => 'user1',
            'password' => 'pass123',
            'server' => 'vpn.example.com',
            'ip_tunnel' => '10.10.0.50',
            'local_addrss' => '10.10.0.1',
            'wg_private_key' => 'PRIV',
            'wg_server_public_key' => 'SRV',
        ];

        $l2tp = new Tunnel($base + ['protocol' => 'l2tp']);
        $this->assertStringContainsString('/interface l2tp-client add', $l2tp->clientScript());
        $this->assertStringContainsString('connect-to="vpn.example.com"', $l2tp->clientScript());

        $pptp = new Tunnel($base + ['protocol' => 'pptp']);
        $this->assertStringContainsString('/interface pptp-client add', $pptp->clientScript());

        $sstp = new Tunnel($base + ['protocol' => 'sstp']);
        $this->assertStringContainsString('/interface sstp-client add', $sstp->clientScript());
        $this->assertStringContainsString('port=4443', $sstp->clientScript());

        $ovpn = new Tunnel($base + ['protocol' => 'openvpn']);
        $this->assertStringContainsString('/interface ovpn-client add', $ovpn->clientScript());
        $this->assertStringContainsString('port=1194', $ovpn->clientScript());
        $this->assertStringContainsString('cipher=aes256-gcm', $ovpn->clientScript());
        $this->assertStringContainsString('auth=sha256', $ovpn->clientScript());
        $this->assertStringContainsString('protocol=udp', $ovpn->clientScript());
    }

    public function test_sync_protocols_command_reports_routeros_unreachable(): void
    {
        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(false);
        $mock->shouldNotReceive('ensureProtocolServers');
        $this->app->instance(RouterosService::class, $mock);

        $this->artisan('tunnels:sync-protocols')
            ->expectsOutputToContain('tidak dapat dihubungi')
            ->assertFailed();
    }

    public function test_sync_protocols_command_prints_protocol_report(): void
    {
        $mock = Mockery::mock(RouterosService::class);
        $mock->shouldReceive('connect')->andReturn(true);
        $mock->shouldReceive('ensureProtocolServers')
            ->once()
            ->andReturn(['certificate: tunnel-cert', 'pptp: siap', 'sstp: siap di port 4443', 'openvpn: siap di port 1194', 'wireguard: wg-tunnel port 51820']);
        $this->app->instance(RouterosService::class, $mock);

        $this->artisan('tunnels:sync-protocols')
            ->expectsOutputToContain('pptp: siap')
            ->expectsOutputToContain('wireguard: wg-tunnel port 51820')
            ->expectsOutputToContain('Sinkronisasi server protokol tunnel selesai.')
            ->assertSuccessful();
    }

    public function test_tunnel_certificate_usage_supports_standard_openvpn_clients(): void
    {
        $service = new class extends RouterosService {
            public function __construct()
            {
            }

            public function hasServerKeyUsage(array $certificate): bool
            {
                return $this->certificateHasServerKeyUsage($certificate);
            }
        };

        $this->assertFalse($service->hasServerKeyUsage(['key-usage' => 'tls-server']));
        $this->assertTrue($service->hasServerKeyUsage(['key-usage' => RouterosService::TUNNEL_CERT_KEY_USAGE]));
        $this->assertSame(
            'digital-signature,key-encipherment,tls-server',
            RouterosService::TUNNEL_CERT_KEY_USAGE
        );
    }

    public function test_routeros_add_tunnel_uses_ppp_service_for_selected_protocol(): void
    {
        $client = Mockery::mock(\RouterOS\Client::class);
        $queries = [];
        $raw = ['!done'];

        $client->shouldReceive('query')->andReturnUsing(function ($query) use (&$queries, &$raw, $client) {
            $queries[] = $query;
            $raw = match ($query->getQuery()[0]) {
                '/ppp/profile/print' => ['!re', '=.id=*1', '=name=default', '=local-address=10.10.0.1', '=remote-address=tunnel-pool', '=change-tcp-mss=yes', '!done'],
                default => ['!done'],
            };

            return $client;
        });
        $client->shouldReceive('read')->with(false)->andReturnUsing(function () use (&$raw) {
            return $raw;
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

        $service->addTunnel('user-ovpn', 'pass123', '10.10.0.1', '10.10.0.50', 'default', 'openvpn');

        $secretQuery = null;
        foreach ($queries as $query) {
            if ($query->getQuery()[0] === '/ppp/secret/add') {
                $secretQuery = $query->getQuery();
            }
        }

        $this->assertNotNull($secretQuery);
        $this->assertContains('=service=ovpn', $secretQuery);
        $this->assertContains('=name=user-ovpn', $secretQuery);
        $this->assertContains('=profile=default', $secretQuery);
    }
}
