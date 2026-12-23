<?php

namespace App\Support;

use App\Models\Tunnel;
use RuntimeException;

class TunnelProtocols
{
    private static ?array $protocolsCache = null;

    public static function supportedKeys(): array
    {
        return ['l2tp', 'pptp', 'sstp', 'openvpn', 'wireguard'];
    }

    public static function labels(): array
    {
        return [
            'l2tp' => 'L2TP',
            'pptp' => 'PPTP',
            'sstp' => 'SSTP',
            'openvpn' => 'OpenVPN',
            'wireguard' => 'WireGuard',
        ];
    }

    public static function services(): array
    {
        return [
            'l2tp' => 'l2tp',
            'pptp' => 'pptp',
            'sstp' => 'sstp',
            'openvpn' => 'ovpn',
            'wireguard' => null,
        ];
    }

    public static function defaults(): array
    {
        return [
            'l2tp' => 1701,
            'pptp' => 1723,
            'sstp' => 4443,
            'openvpn' => 1194,
            'wireguard' => 51820,
        ];
    }

    public static function all(): array
    {
        $configured = config('tunnel.protocols', []);
        $seen = [];
        $items = [];

        if (is_array($configured)) {
            foreach ($configured as $protocol) {
                if (! is_array($protocol)) {
                    continue;
                }

                $key = strtolower(trim((string) ($protocol['key'] ?? '')));
                if ($key === '' || ! in_array($key, self::supportedKeys(), true) || isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $defaults = self::defaults();
                $labels = self::labels();
                $services = self::services();

                $port = (int) ($protocol['port'] ?? $defaults[$key]);

                if ($port < 1 || $port > 65535) {
                    $port = $defaults[$key];
                }

                $description = trim((string) ($protocol['description'] ?? ''));

                if ($description === '') {
                    $description = self::descriptionFor($key);
                }

                $items[] = [
                    'key' => $key,
                    'label' => $labels[$key] ?: trim((string) ($protocol['label'] ?? strtoupper($key))),
                    'service' => $services[$key],
                    'port' => $port,
                    'transport' => trim((string) ($protocol['transport'] ?? self::transportFor($key))),
                    'description' => $description,
                ];
            }
        }

        if ($items === []) {
            $items[] = self::make('l2tp');
        }

        return $items;
    }

    public static function keys(): array
    {
        return array_map(fn (array $protocol) => $protocol['key'], self::all());
    }

    public static function find(?string $key): ?array
    {
        $key = strtolower(trim((string) $key));

        if ($key === '') {
            return null;
        }

        foreach (self::all() as $protocol) {
            if ($protocol['key'] === $key) {
                return $protocol;
            }
        }

        return null;
    }

    public static function default(): array
    {
        return self::all()[0];
    }

    public static function defaultKey(): string
    {
        return self::default()['key'];
    }

    public static function label(?string $key): string
    {
        $key = strtolower(trim((string) $key));

        if ($key === '') {
            return self::default()['label'];
        }

        return self::find($key)['label'] ?? strtoupper($key);
    }

    public static function service(?string $key): ?string
    {
        return self::find($key)['service'] ?? self::services()[strtolower((string) $key)] ?? null;
    }

    public static function port(?string $key): int
    {
        return self::find($key)['port'] ?? self::defaults()[strtolower((string) $key)] ?? 0;
    }

    /**
     * Port server protokol VPN yang tidak boleh dipakai sebagai port akses tunnel.
     *
     * @return int[]
     */
    public static function reservedPorts(): array
    {
        return array_values(array_unique(array_map(
            fn (array $protocol) => (int) ($protocol['port'] ?? 0),
            self::all()
        )));
    }

    public static function transport(?string $key): string
    {
        return self::transportFor(strtolower((string) $key));
    }

    protected static function transportFor(string $key): string
    {
        return match ($key) {
            'pptp' => 'TCP + GRE',
            'sstp' => 'TCP / TLS',
            default => 'UDP',
        };
    }

    protected static function descriptionFor(string $key): string
    {
        return match ($key) {
            'pptp' => 'Tunnel PPP klasik (TCP 1723 + GRE), cocok untuk perangkat lama.',
            'sstp' => 'Tunnel PPP melalui TCP/TLS, cocok saat UDP dibatasi jaringan.',
            'openvpn' => 'Tunnel PPP melalui OpenVPN (UDP), standar VPN open source.',
            'wireguard' => 'Tunnel modern berbasis WireGuard (UDP), cepat dan hemat resource.',
            default => 'Tunnel PPP berbasis L2TP (UDP), kompatibel dengan MikroTik RouterOS.',
        };
    }

    protected static function make(string $key): array
    {
        return [
            'key' => $key,
            'label' => self::labels()[$key] ?? strtoupper($key),
            'service' => self::services()[$key] ?? null,
            'port' => self::defaults()[$key] ?? 0,
            'transport' => self::transportFor($key),
            'description' => self::descriptionFor($key),
        ];
    }

    public static function wireguardInterface(): string
    {
        return (string) config('tunnel.wireguard_interface', 'wg-tunnel');
    }

    /**
     * Buat keypair WireGuard (Curve25519) memakai libsodium.
     *
     * @return array{private: string, public: string}
     */
    public static function generateWireguardKeypair(): array
    {
        if (! function_exists('sodium_crypto_box_keypair')) {
            throw new RuntimeException('Ekstensi PHP sodium diperlukan untuk membuat keypair WireGuard.');
        }

        $keypair = sodium_crypto_box_keypair();
        $private = sodium_crypto_box_secretkey($keypair);
        $public = sodium_crypto_box_publickey($keypair);

        // Clamp sesuai spesifikasi Curve25519/WireGuard.
        $private[0] = chr(ord($private[0]) & 248);
        $private[31] = chr((ord($private[31]) & 127) | 64);

        return [
            'private' => base64_encode($private),
            'public' => base64_encode($public),
        ];
    }

    public static function clientScript(Tunnel $tunnel): string
    {
        $protocol = $tunnel->protocolKey();
        $server = $tunnel->server;
        $user = $tunnel->username;
        $pass = $tunnel->password;
        $name = $protocol . '-' . $server . '-' . $user;
        $profile = $tunnel->server;

        return match ($protocol) {
            'pptp' => ':if ([:len [/ppp profile find name="' . $profile . '"]]=0) do={/ppp profile add name="' . $profile . '" comment="' . $profile . '"};/interface pptp-client add connect-to="' . $server . '" user="' . $user . '" password="' . $pass . '" profile=' . $profile . ' name="' . $name . '" keepalive-timeout=10 use-peer-dns=no disabled=no comment="' . $server . '-' . $user . ' PPTP";',
            'sstp' => ':if ([:len [/ppp profile find name="' . $profile . '"]]=0) do={/ppp profile add name="' . $profile . '" comment="' . $profile . '"};/interface sstp-client add connect-to="' . $server . '" port=' . TunnelProtocols::port('sstp') . ' user="' . $user . '" password="' . $pass . '" profile=' . $profile . ' name="' . $name . '" keepalive-timeout=10 verify-server-certificate=no disabled=no comment="' . $server . '-' . $user . ' SSTP";',
            'openvpn' => ':if ([:len [/ppp profile find name="' . $profile . '"]]=0) do={/ppp profile add name="' . $profile . '" comment="' . $profile . '"};/interface ovpn-client add connect-to="' . $server . '" port=' . TunnelProtocols::port('openvpn') . ' protocol=udp mode=ip user="' . $user . '" password="' . $pass . '" cipher=aes256-gcm auth=sha256 profile=' . $profile . ' name="' . $name . '" verify-server-certificate=no disabled=no comment="' . $server . '-' . $user . ' OpenVPN";',
            'wireguard' => '/interface wireguard add name="wg-' . $user . '" private-key="' . $tunnel->wg_private_key . '" mtu=1420 disabled=no comment="' . $server . '-' . $user . ' WireGuard";/ip address add address=' . $tunnel->ip_tunnel . '/32 interface="wg-' . $user . '" comment="' . $server . '-' . $user . ' WireGuard";/interface wireguard peers add interface="wg-' . $user . '" public-key="' . $tunnel->wg_server_public_key . '" allowed-address=10.10.0.0/24 endpoint-address="' . $server . '" endpoint-port=' . TunnelProtocols::port('wireguard') . ' persistent-keepalive=25s comment="' . $server . '-' . $user . ' WireGuard";/ip route add dst-address=10.10.0.0/24 gateway="wg-' . $user . '" comment="' . $server . '-' . $user . ' WireGuard";',
            default => ':if ([:len [/ppp profile find name="' . $profile . '"]]=0) do={/ppp profile add name="' . $profile . '" comment="' . $profile . '"};/interface l2tp-client add user="' . $user . '" password="' . $pass . '" connect-to="' . $server . '" profile=' . $profile . ' name="l2tp-' . $server . '-' . $user . '" keepalive-timeout=10 use-peer-dns=no disabled=no comment="' . $server . '-' . $user . ' L2TP";',
        };
    }
}
