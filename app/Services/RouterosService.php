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

    public const TUNNEL_CERT_KEY_USAGE = 'digital-signature,key-encipherment,tls-server';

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

    /**
     * Buat atau ambil PPP secret / peer WireGuard untuk satu tunnel.
     *
     * @param  string  $protocol  l2tp|pptp|sstp|openvpn|wireguard
     */
    public function addTunnel($name, $pass, $localaddress, $remoteadress, $mainprofile, $protocol = 'l2tp', $wgPublicKey = null)
    {
        $protocol = strtolower((string) ($protocol ?: 'l2tp'));

        if ($protocol === 'wireguard') {
            if (empty($wgPublicKey)) {
                throw new RuntimeException('Public key WireGuard klien belum tersedia.');
            }

            $server = $this->ensureWireguardServer();

            $query = (new Query('/interface/wireguard/peers/add'))
                ->equal('interface', $server['name'])
                ->equal('public-key', $wgPublicKey)
                ->equal('allowed-address', $remoteadress . '/32')
                ->equal('comment', strtoupper($name));

            $raw = $this->client()->query($query)->read(false);
            $this->assertNoTrap($raw, 'tambah peer WireGuard ' . $name);

            $rateLimit = trim((string) (\App\Support\TunnelPackages::find($mainprofile)['rate_limit'] ?? ''));
            if ($rateLimit !== '') {
                $queue = (new Query('/queue/simple/add'))
                    ->equal('name', 'wg-' . $name)
                    ->equal('target', $remoteadress . '/32')
                    ->equal('max-limit', $rateLimit)
                    ->equal('comment', strtoupper($name) . '-WG');

                $raw = $this->client()->query($queue)->read(false);
                $this->assertNoTrap($raw, 'tambah queue WireGuard ' . $name);
            }

            if (empty($server['public_key'])) {
                throw new RuntimeException('Public key server WireGuard tidak tersedia di RouterOS.');
            }

            return $server['public_key'];
        }

        if (! $this->profileExists($mainprofile)) {
            throw new RuntimeException(
                'PPP profile "' . $mainprofile . '" belum tersedia di RouterOS. '
                . 'Jalankan "php artisan tunnels:sync-profiles" atau buat profile tersebut di RouterOS.'
            );
        }

        $service = \App\Support\TunnelProtocols::service($protocol) ?? 'l2tp';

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
        $query->equal('service', $service);

        $raw = $this->client()->query($query)->read(false);
        $this->assertNoTrap($raw, 'tambah PPP secret ' . $name);

        return null;
    }

    /**
     * Pastikan interface WireGuard server ada beserta alamat gateway tunnel.
     *
     * @return array{name: string, port: int, public_key: string, private_key: string}
     */
    public function ensureWireguardServer(): array
    {
        $name = \App\Support\TunnelProtocols::wireguardInterface();
        $port = \App\Support\TunnelProtocols::port('wireguard');

        $record = $this->findFirstRecord('/interface/wireguard/print', 'name', $name);

        if ($record === null) {
            $raw = $this->client()->query((new Query('/interface/wireguard/add'))
                ->equal('name', $name)
                ->equal('listen-port', (string) $port)
                ->equal('mtu', '1420'))->read(false);
            $this->assertNoTrap($raw, 'tambah interface WireGuard ' . $name);

            $record = $this->findFirstRecord('/interface/wireguard/print', 'name', $name);

            if ($record === null) {
                throw new RuntimeException('Interface WireGuard "' . $name . '" gagal dibuat di RouterOS.');
            }
        } elseif ((int) ($record['listen-port'] ?? 0) !== $port && isset($record['.id'])) {
            $raw = $this->client()->query((new Query('/interface/wireguard/set'))
                ->equal('.id', $record['.id'])
                ->equal('listen-port', (string) $port))->read(false);
            $this->assertNoTrap($raw, 'perbarui port WireGuard ' . $name);
        }

        $addresses = $this->parseRecords(
            $this->client()->query((new Query('/ip/address/print'))->where('interface', $name))->read(false)
        );
        $addressRecord = null;

        foreach ($addresses as $address) {
            if (($address['interface'] ?? '') === $name) {
                $addressRecord = $address;

                break;
            }
        }

        $gatewayAddress = self::PROFILE_LOCAL_ADDRESS . '/24';

        if ($addressRecord === null) {
            $raw = $this->client()->query((new Query('/ip/address/add'))
                ->equal('address', $gatewayAddress)
                ->equal('interface', $name)
                ->equal('comment', 'TunnelMikrotikBot-WG'))->read(false);
            $this->assertNoTrap($raw, 'tambah alamat WireGuard ' . $name);
        } elseif (($addressRecord['address'] ?? '') !== $gatewayAddress && isset($addressRecord['.id'])) {
            $raw = $this->client()->query((new Query('/ip/address/set'))
                ->equal('.id', $addressRecord['.id'])
                ->equal('address', $gatewayAddress))->read(false);
            $this->assertNoTrap($raw, 'perbarui alamat WireGuard ' . $name);
        }

        return [
            'name' => $name,
            'port' => $port,
            'public_key' => (string) ($record['public-key'] ?? ''),
            'private_key' => (string) ($record['private-key'] ?? ''),
        ];
    }

    /**
     * Siapkan server semua protokol VPN di RouterOS secara idempoten.
     *
     * @return array<int, string> ringkasan perubahan/status
     */
    public function ensureProtocolServers(): array
    {
        $report = [];
        $certificate = $this->ensureTunnelCertificate();
        $report[] = 'certificate: ' . $certificate;

        // PPTP
        $pptp = $this->findFirstRecord('/interface/pptp-server/server/print');
        $pptpWanted = [
            'enabled' => 'true',
            'default-profile' => 'default',
            'authentication' => 'mschap1,mschap2',
        ];
        if ($pptp === null || $this->recordDiffers($pptp, $pptpWanted)) {
            $raw = $this->client()->query((new Query('/interface/pptp-server/server/set'))
                ->equal('enabled', 'yes')
                ->equal('default-profile', 'default')
                ->equal('authentication', 'mschap1,mschap2'))->read(false);
            $this->assertNoTrap($raw, 'aktifkan server PPTP');
            $report[] = 'pptp: diaktifkan';
        } else {
            $report[] = 'pptp: siap';
        }

        // SSTP
        $sstpPort = \App\Support\TunnelProtocols::port('sstp');
        $sstp = $this->findFirstRecord('/interface/sstp-server/server/print');
        $sstpWanted = [
            'enabled' => 'true',
            'port' => (string) $sstpPort,
            'default-profile' => 'default',
            'certificate' => $certificate,
        ];
        if ($sstp === null || $this->recordDiffers($sstp, $sstpWanted)) {
            $raw = $this->client()->query((new Query('/interface/sstp-server/server/set'))
                ->equal('enabled', 'yes')
                ->equal('port', (string) $sstpPort)
                ->equal('certificate', $certificate)
                ->equal('default-profile', 'default'))->read(false);
            $this->assertNoTrap($raw, 'aktifkan server SSTP');
            $report[] = 'sstp: diaktifkan di port ' . $sstpPort;
        } else {
            $report[] = 'sstp: siap di port ' . $sstpPort;
        }

        // OpenVPN
        $ovpnName = 'ovpn-tunnel';
        $ovpnPort = \App\Support\TunnelProtocols::port('openvpn');
        $ovpn = $this->findFirstRecord('/interface/ovpn-server/server/print', 'name', $ovpnName);
        $ovpnWanted = [
            'disabled' => 'false',
            'port' => (string) $ovpnPort,
            'protocol' => 'udp',
            'certificate' => $certificate,
            'default-profile' => 'default',
            'cipher' => 'aes256-gcm',
            'auth' => 'sha256',
        ];
        if ($ovpn === null) {
            $raw = $this->client()->query((new Query('/interface/ovpn-server/server/add'))
                ->equal('name', $ovpnName)
                ->equal('port', (string) $ovpnPort)
                ->equal('protocol', 'udp')
                ->equal('mode', 'ip')
                ->equal('certificate', $certificate)
                ->equal('default-profile', 'default')
                ->equal('auth', 'sha256')
                ->equal('cipher', 'aes256-gcm')
                ->equal('disabled', 'yes'))->read(false);
            $this->assertNoTrap($raw, 'tambah server OpenVPN');

            $ovpn = $this->findFirstRecord('/interface/ovpn-server/server/print', 'name', $ovpnName);
            $report[] = 'openvpn: dibuat di port ' . $ovpnPort;
        }
        if ($ovpn !== null && $this->recordDiffers($ovpn, $ovpnWanted)) {
            if (! isset($ovpn['.id'])) {
                throw new RuntimeException('Server OpenVPN tidak memiliki .id di RouterOS.');
            }
            $raw = $this->client()->query((new Query('/interface/ovpn-server/server/set'))
                ->equal('.id', $ovpn['.id'])
                ->equal('disabled', 'no')
                ->equal('port', (string) $ovpnPort)
                ->equal('protocol', 'udp')
                ->equal('certificate', $certificate)
                ->equal('default-profile', 'default')
                ->equal('cipher', 'aes256-gcm')
                ->equal('auth', 'sha256'))->read(false);
            $this->assertNoTrap($raw, 'perbarui server OpenVPN');
            $report[] = 'openvpn: diaktifkan di port ' . $ovpnPort;
        } elseif ($ovpn !== null) {
            $report[] = 'openvpn: siap di port ' . $ovpnPort;
        }

        // WireGuard
        $wg = $this->ensureWireguardServer();
        $report[] = 'wireguard: ' . $wg['name'] . ' port ' . $wg['port'];

        return $report;
    }

    /**
     * Buat CA dan sertifikat server untuk SSTP/OpenVPN bila belum ada.
     */
    protected function ensureTunnelCertificate(): string
    {
        $caName = 'tunnel-ca';
        $certName = 'tunnel-cert';

        $ca = $this->findFirstRecord('/certificate/print', 'name', $caName);

        if ($ca === null) {
            $raw = $this->client()->query((new Query('/certificate/add'))
                ->equal('name', $caName)
                ->equal('common-name', 'TunnelMikrotikBot CA')
                ->equal('key-usage', 'key-cert-sign,crl-sign')
                ->equal('days-valid', '3650'))->read(false);
            $this->assertNoTrap($raw, 'tambah CA tunnel');

            $ca = $this->findFirstRecord('/certificate/print', 'name', $caName);
        }

        if ($ca !== null && ($ca['authority'] ?? 'false') !== 'true' && isset($ca['.id'])) {
            $raw = $this->client()->query((new Query('/certificate/sign'))
                ->equal('.id', $ca['.id']))->read(false);
            $this->assertNoTrap($raw, 'tanda tangani CA tunnel');
            $this->waitForCertificate($caName, fn (array $record) => ($record['authority'] ?? 'false') === 'true');
        }

        $cert = $this->findFirstRecord('/certificate/print', 'name', $certName);

        if ($cert !== null && ! $this->certificateHasServerKeyUsage($cert) && isset($cert['.id'])) {
            // Sertifikat lama hanya punya EKU serverAuth tanpa Key Usage sehingga ditolak
            // klien OpenVPN dengan remote-cert-tls server. Ganti agar sesuai standar.
            $raw = $this->client()->query((new Query('/certificate/remove'))
                ->equal('.id', $cert['.id']))->read(false);
            $this->assertNoTrap($raw, 'hapus sertifikat tunnel lama');
            $cert = null;
        }

        if ($cert === null) {
            $raw = $this->client()->query((new Query('/certificate/add'))
                ->equal('name', $certName)
                ->equal('common-name', 'tunnelmikrotikbot')
                ->equal('key-usage', self::TUNNEL_CERT_KEY_USAGE)
                ->equal('days-valid', '3650'))->read(false);
            $this->assertNoTrap($raw, 'tambah sertifikat tunnel');

            $cert = $this->findFirstRecord('/certificate/print', 'name', $certName);
        }

        if ($cert !== null && ($cert['issued'] ?? 'false') !== 'true' && isset($cert['.id'])) {
            $raw = $this->client()->query((new Query('/certificate/sign'))
                ->equal('.id', $cert['.id'])
                ->equal('ca', $caName))->read(false);
            $this->assertNoTrap($raw, 'tanda tangani sertifikat tunnel');
            $this->waitForCertificate($certName, fn (array $record) => ($record['issued'] ?? 'false') === 'true');
        }

        return $certName;
    }

    /**
     * @param  array<string, string>  $cert
     */
    protected function certificateHasServerKeyUsage(array $cert): bool
    {
        $usage = array_filter(array_map(
            'trim',
            explode(',', strtolower((string) ($cert['key-usage'] ?? '')))
        ));

        return array_diff(['digital-signature', 'key-encipherment', 'tls-server'], $usage) === [];
    }

    /**
     * Tunggu proses signing sertifikat RouterOS selesai (maksimal beberapa detik).
     *
     * @param  callable(array<string, string>): bool  $ready
     */
    protected function waitForCertificate(string $name, callable $ready): void
    {
        for ($i = 0; $i < 20; $i++) {
            $record = $this->findFirstRecord('/certificate/print', 'name', $name);

            if ($record !== null && $ready($record)) {
                return;
            }

            usleep(500000);
        }
    }

    /**
     * @return array<string, string>|null
     */
    protected function findFirstRecord(string $command, ?string $key = null, ?string $value = null): ?array
    {
        $query = new Query($command);
        if ($key !== null && $value !== null) {
            $query->where($key, $value);
        }

        $raw = $this->client()->query($query)->read(false);

        if (in_array('!trap', $raw, true) || in_array('!fatal', $raw, true)) {
            return null;
        }

        foreach ($this->parseRecords($raw) as $record) {
            if ($key === null || ($record[$key] ?? null) === $value) {
                return $record;
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $record
     * @param array<string, string> $wanted
     */
    protected function recordDiffers(array $record, array $wanted): bool
    {
        foreach ($wanted as $key => $value) {
            if (strtolower((string) ($record[$key] ?? '')) !== strtolower($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hapus artefak tunnel (PPP secret / peer WireGuard dan NAT) yang sempat dibuat.
     *
     * @param array<int, string> $natPorts
     */
    public function removeTunnelArtifacts(string $name, array $natPorts = [], bool $removeSecret = true, string $protocol = 'l2tp'): void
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

        if (strtolower($protocol) === 'wireguard') {
            $raw = $client->query((new Query('/interface/wireguard/peers/print'))->where('comment', strtoupper($name)))->read(false);

            if (! in_array('!trap', $raw, true) && ! in_array('!fatal', $raw, true)) {
                foreach ($this->parseRecords($raw) as $row) {
                    if (isset($row['.id']) && strtoupper((string) ($row['comment'] ?? '')) === strtoupper($name)) {
                        $client->query((new Query('/interface/wireguard/peers/remove'))->equal('.id', $row['.id']))->read(false);
                    }
                }
            }

            $raw = $client->query((new Query('/queue/simple/print'))->where('comment', strtoupper($name) . '-WG'))->read(false);

            if (! in_array('!trap', $raw, true) && ! in_array('!fatal', $raw, true)) {
                foreach ($this->parseRecords($raw) as $row) {
                    if (isset($row['.id']) && strtoupper((string) ($row['comment'] ?? '')) === strtoupper($name) . '-WG') {
                        $client->query((new Query('/queue/simple/remove'))->equal('.id', $row['.id']))->read(false);
                    }
                }
            }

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
