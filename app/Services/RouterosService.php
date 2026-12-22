<?php

namespace App\Services;

use App\Support\TunnelPackages;
use RouterOS\Client;
use RouterOS\Config;
use RouterOS\Query;
use RuntimeException;

class RouterosService
{
    public const PROFILE_LOCAL_ADDRESS = '10.10.0.1';

    public const PROFILE_REMOTE_ADDRESS = 'tunnel-pool';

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

    /**
     * Ambil daftar PPP profile dari RouterOS.
     *
     * @return array<int, array<string, string>>
     */
    public function getPppProfiles(): array
    {
        $raw = $this->client()->query(new Query('/ppp/profile/print'))->read(false);
        $this->assertNoTrap($raw, 'daftar PPP profile');

        return $this->parseRecords($raw);
    }

    /**
     * Cari satu PPP profile berdasarkan nama.
     *
     * @return array<string, string>|null
     */
    public function findPppProfile(string $name): ?array
    {
        $raw = $this->client()
            ->query((new Query('/ppp/profile/print'))->where('name', $name))
            ->read(false);
        $this->assertNoTrap($raw, 'PPP profile ' . $name);

        foreach ($this->parseRecords($raw) as $record) {
            if (($record['name'] ?? null) === $name) {
                return $record;
            }
        }

        return null;
    }

    public function profileExists(string $name): bool
    {
        return $this->findPppProfile($name) !== null;
    }

    /**
     * Buat PPP profile baru untuk sebuah paket.
     *
     * @param array{label?: string, profile: string, rate_limit?: string} $package
     */
    public function addPppProfile(array $package): void
    {
        $query = new Query('/ppp/profile/add');
        $query->equal('name', $package['profile']);
        $query->equal('local-address', self::PROFILE_LOCAL_ADDRESS);
        $query->equal('remote-address', self::PROFILE_REMOTE_ADDRESS);
        $query->equal('change-tcp-mss', 'yes');

        if (($package['rate_limit'] ?? '') !== '') {
            $query->equal('rate-limit', $package['rate_limit']);
        }

        if (($package['label'] ?? '') !== '') {
            $query->equal('comment', 'TunnelMikrotikBot: ' . $package['label']);
        }

        $raw = $this->client()->query($query)->read(false);
        $this->assertNoTrap($raw, 'tambah PPP profile ' . $package['profile']);
    }

    /**
     * Perbarui PPP profile agar sesuai konfigurasi paket.
     *
     * @param array{label?: string, profile: string, rate_limit?: string} $package
     * @param array<string, string> $existing
     */
    public function updatePppProfile(array $existing, array $package): void
    {
        $id = $existing['.id'] ?? null;

        if ($id === null || $id === '') {
            throw new RuntimeException('PPP profile ' . $package['profile'] . ' tidak memiliki .id di RouterOS.');
        }

        $query = new Query('/ppp/profile/set');
        $query->equal('.id', $id);
        $query->equal('local-address', self::PROFILE_LOCAL_ADDRESS);
        $query->equal('remote-address', self::PROFILE_REMOTE_ADDRESS);
        $query->equal('change-tcp-mss', 'yes');

        if (($package['rate_limit'] ?? '') !== '') {
            $query->equal('rate-limit', $package['rate_limit']);
        } else {
            $query->add('!rate-limit');
        }

        if (($package['label'] ?? '') !== '') {
            $query->equal('comment', 'TunnelMikrotikBot: ' . $package['label']);
        }

        $raw = $this->client()->query($query)->read(false);
        $this->assertNoTrap($raw, 'perbarui PPP profile ' . $package['profile']);
    }

    /**
     * Pastikan PPP profile untuk paket tersedia; buat bila belum ada.
     *
     * @param array{label?: string, profile: string, rate_limit?: string} $package
     */
    public function ensureProfile(array $package): void
    {
        if (! $this->profileExists($package['profile'])) {
            $this->addPppProfile($package);
        }
    }

    /**
     * Sinkronkan seluruh paket ke PPP profile RouterOS.
     *
     * @param array<int, array{label?: string, profile: string, rate_limit?: string}> $packages
     * @return array{created: array<int, string>, updated: array<int, string>, unchanged: array<int, string>}
     */
    public function syncProfiles(array $packages): array
    {
        $result = [
            'created' => [],
            'updated' => [],
            'unchanged' => [],
        ];

        foreach ($packages as $package) {
            $profile = (string) ($package['profile'] ?? '');

            if ($profile === '') {
                continue;
            }

            $existing = $this->findPppProfile($profile);

            if ($existing === null) {
                $this->addPppProfile($package);
                $result['created'][] = $profile;

                continue;
            }

            if ($this->profileMatches($existing, $package)) {
                $result['unchanged'][] = $profile;

                continue;
            }

            $this->updatePppProfile($existing, $package);
            $result['updated'][] = $profile;
        }

        return $result;
    }

    /**
     * @param array<string, string> $existing
     * @param array{rate_limit?: string} $package
     */
    protected function profileMatches(array $existing, array $package): bool
    {
        $rateLimit = trim((string) ($existing['rate-limit'] ?? ''));

        if ($rateLimit === '0/0') {
            $rateLimit = '';
        }

        return ($existing['local-address'] ?? '') === self::PROFILE_LOCAL_ADDRESS
            && ($existing['remote-address'] ?? '') === self::PROFILE_REMOTE_ADDRESS
            && in_array(strtolower((string) ($existing['change-tcp-mss'] ?? '')), ['yes', 'true'], true)
            && $rateLimit === trim((string) ($package['rate_limit'] ?? ''));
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
        if (! $this->profileExists($mainprofile)) {
            throw new RuntimeException(
                'PPP profile "' . $mainprofile . '" belum tersedia di RouterOS. '
                . 'Jalankan "php artisan tunnels:sync-profiles" atau buat profile tersebut di RouterOS.'
            );
        }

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

        $raw = $this->client()->query($query)->read(false);
        $this->assertNoTrap($raw, 'tambah PPP secret ' . $name);

        return null;
    }

    /**
     * Hapus artefak tunnel (PPP secret dan NAT) yang sempat dibuat saat rollback.
     *
     * @param array<int, string> $natPorts
     */
    public function removeTunnelArtifacts(string $name, array $natPorts = [], bool $removeSecret = true): void
    {
        $client = $this->client();

        foreach ($natPorts as $port) {
            $raw = $client->query((new Query('/ip/firewall/nat/print'))->where('dst-port', $port))->read(false);

            if (in_array('!trap', $raw, true) || in_array('!fatal', $raw, true)) {
                continue;
            }

            foreach ($this->parseRecords($raw) as $row) {
                $comment = strtoupper((string) ($row['comment'] ?? ''));

                if (isset($row['.id']) && str_starts_with($comment, strtoupper($name) . '-NAT')) {
                    $client->query((new Query('/ip/firewall/nat/remove'))->equal('.id', $row['.id']))->read(false);
                }
            }
        }

        if (! $removeSecret) {
            return;
        }

        $raw = $client->query((new Query('/ppp/secret/print'))->where('name', $name))->read(false);

        if (in_array('!trap', $raw, true) || in_array('!fatal', $raw, true)) {
            return;
        }

        foreach ($this->parseRecords($raw) as $row) {
            if (isset($row['.id'])) {
                $client->query((new Query('/ppp/secret/remove'))->equal('.id', $row['.id']))->read(false);
            }
        }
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

        $raw = $this->client()->query($api)->read(false);
        $this->assertNoTrap($raw, 'tambah NAT API ' . $name);

        return null;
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

        $raw = $this->client()->query($winbox)->read(false);
        $this->assertNoTrap($raw, 'tambah NAT Winbox ' . $name);

        return null;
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

        $raw = $this->client()->query($web)->read(false);
        $this->assertNoTrap($raw, 'tambah NAT Web ' . $name);

        return null;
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
     * Ubah balasan mentah RouterOS menjadi daftar record (setiap !re).
     *
     * @param  array<int, string>  $raw
     * @return array<int, array<string, string>>
     */
    protected function parseRecords(array $raw): array
    {
        $records = [];
        $current = null;

        foreach ($raw as $word) {
            if (! is_string($word)) {
                continue;
            }

            if ($word === '!re') {
                if ($current !== null) {
                    $records[] = $current;
                }
                $current = [];

                continue;
            }

            if (in_array($word, ['!done', '!trap', '!fatal'], true)) {
                if ($current !== null) {
                    $records[] = $current;
                    $current = null;
                }

                continue;
            }

            if ($current !== null && preg_match('/^=([^=]+)=(.*)$/s', $word, $matches)) {
                $current[$matches[1]] = $matches[2];
            }
        }

        if ($current !== null) {
            $records[] = $current;
        }

        return $records;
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
