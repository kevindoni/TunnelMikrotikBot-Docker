<?php

namespace App\Services;

use RouterOS\Client;
use RouterOS\Config;
use RouterOS\Query;
use RuntimeException;

class RouterosService
{
    protected Config $config;
    protected ?Client $ros = null;

    public function __construct()
    {
        $this->config = new Config([
            'host' => config('routeros-api.host'),
            'user' => config('routeros-api.user'),
            'pass' => config('routeros-api.pass'),
            'port' => (int) config('routeros-api.port'),
            'timeout' => 3,
            'attempts' => 1,
            'delay' => 1,
            'socket_timeout' => 10,
            'socket_blocking' => true,
            'socket_options' => [
                'tcp_nodelay' => true
            ]
        ]);
    }

    /**
     * Buat client RouterOS secara lazy agar halaman GET tidak selalu membuka koneksi.
     */
    public function client(): Client
    {
        if ($this->ros === null) {
            $this->ros = new Client($this->config);
        }

        return $this->ros;
    }

    public function connect(): bool
    {
        try {
            $this->client();

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    public function addTunnel($name, $pass, $localaddress, $remoteadress, $mainprofile)
    {
        $query = new Query('/ppp/secret/add');
        $query->equal('name', $name);
        $query->equal('password', $pass);
        if (! empty($localaddress)) {
            $query->equal('local-address', $localaddress);
        }
        if (! empty($remoteadress)) {
            $query->equal('remote-address', $remoteadress);
        }
        $query->equal('comment', strtoupper($name));
        $query->equal('profile', $mainprofile);
        $query->equal('service', 'l2tp');

        return $this->client()->qr($query);
    }

    public function addFirewallNatApi($name, $remoteadress, $portapi)
    {
        $api = (new Query('/ip/firewall/nat/add'))
            ->equal('chain', 'dstnat')
            ->equal('action', 'dst-nat')
            ->equal('to-addresses', $remoteadress)
            ->equal('to-ports', '8728')
            ->equal('protocol', 'tcp')
            ->equal('dst-port', $portapi)
            ->equal('comment', strtoupper($name . '-NAT-API'))
            ->equal('disabled', 'no');

        return $this->client()->qr($api);
    }

    public function addFirewallNatWinbox($name, $remoteadress, $portwinbox)
    {
        $winbox = (new Query('/ip/firewall/nat/add'))
            ->equal('chain', 'dstnat')
            ->equal('action', 'dst-nat')
            ->equal('to-addresses', $remoteadress)
            ->equal('to-ports', '8291')
            ->equal('protocol', 'tcp')
            ->equal('dst-port', $portwinbox)
            ->equal('comment', strtoupper($name . '-NAT-WINBOX'))
            ->equal('disabled', 'no');

        return $this->client()->qr($winbox);
    }

    public function addFirewallNatWeb($name, $remoteadress, $portweb)
    {
        $web = (new Query('/ip/firewall/nat/add'))
            ->equal('chain', 'dstnat')
            ->equal('action', 'dst-nat')
            ->equal('to-addresses', $remoteadress)
            ->equal('to-ports', '80')
            ->equal('protocol', 'tcp')
            ->equal('dst-port', $portweb)
            ->equal('comment', strtoupper($name . '-NAT-WEB'))
            ->equal('disabled', 'no');

        return $this->client()->qr($web);
    }

    public function editTunnel($id, $username, $password, $localaddress, $remoteaddress)
    {
        $query = new Query('/ppp/secret/set');
        $query->where('name', $username);
        $query->equal('.id', $id);
        $query->equal('name', $username);
        $query->equal('password', $password);
        $query->equal('comment', $username);
        if (! empty($localaddress)) {
            $query->equal('local-address', $localaddress);
        }
        if (! empty($remoteaddress)) {
            $query->equal('remote-address', $remoteaddress);
        }

        return $this->client()->qr($query);
    }

    /**
     * Baca identitas dan resource sistem RouterOS (read-only).
     *
     * Hanya mengirim perintah print ke /system/identity/print dan
     * /system/resource/print. Tidak ada perintah perubahan konfigurasi.
     *
     * @return array{identity: string|null, resource: array<string, string>}
     *
     * @throws \Throwable ketika RouterOS tidak dapat dihubungi atau menolak perintah
     */
    public function readSystemStatus(): array
    {
        $client = $this->client();

        $identityRaw = $client->query(new Query('/system/identity/print'))->read(false);
        $this->assertNoTrap($identityRaw, 'identitas sistem');
        $identityAttributes = $this->parseAttributes($identityRaw);

        $resourceRaw = $client->query(new Query('/system/resource/print'))->read(false);
        $this->assertNoTrap($resourceRaw, 'resource sistem');
        $resourceAttributes = $this->parseAttributes($resourceRaw);

        return [
            'identity' => $identityAttributes['name'] ?? null,
            'resource' => $resourceAttributes,
        ];
    }

    /**
     * Ubah balasan mentah RouterOS menjadi pasangan atribut => nilai.
     *
     * @param  array<int, string>  $raw
     * @return array<string, string>
     */
    protected function parseAttributes(array $raw): array
    {
        $attributes = [];

        foreach ($raw as $word) {
            if (! is_string($word)) {
                continue;
            }

            if (preg_match('/^=([^=]+)=(.*)$/s', $word, $matches)) {
                $attributes[$matches[1]] = $matches[2];
            }
        }

        return $attributes;
    }

    /**
     * Lempar exception jika RouterOS membalas dengan !trap atau !fatal.
     *
     * @param  array<int, string>  $raw
     */
    protected function assertNoTrap(array $raw, string $context): void
    {
        if (! in_array('!trap', $raw, true) && ! in_array('!fatal', $raw, true)) {
            return;
        }

        $message = 'RouterOS menolak permintaan ' . $context . '.';

        foreach ($raw as $word) {
            if (is_string($word) && str_starts_with($word, '=message=')) {
                $message = 'RouterOS: ' . substr($word, strlen('=message='));

                break;
            }
        }

        throw new RuntimeException($message);
    }

    public function getIpFirewallNat($win)
    {
        $query = new Query('/ip/firewall/nat/print');
        $query->where('dst-port', $win);

        return $this->client()->query($query)->read();
    }
}
