<?php

$parseServers = function (?string $raw): array {
    $servers = [];

    foreach (explode(',', (string) $raw) as $entry) {
        $parts = array_map('trim', explode('|', $entry));

        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            continue;
        }

        $servers[] = [
            'label' => $parts[0],
            'host' => $parts[1],
            'ip' => ($parts[2] ?? '') !== '' ? $parts[2] : $parts[1],
        ];
    }

    if ($servers === []) {
        $servers[] = [
            'label' => 'SG-1',
            'host' => 'sg1.mikrotikbot.com',
            'ip' => '103.186.32.12',
        ];
    }

    return $servers;
};

$parsePackages = function (?string $raw): array {
    $packages = [];

    foreach (explode(',', (string) $raw) as $entry) {
        $parts = array_map('trim', explode('|', $entry));

        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            continue;
        }

        $rawPrice = $parts[2] ?? '';
        $price = $rawPrice !== '' && is_numeric($rawPrice) && (int) $rawPrice > 0
            ? (int) $rawPrice
            : null;

        $packages[] = [
            'label' => $parts[0],
            'profile' => $parts[1],
            'price' => $price,
            'description' => $parts[3] ?? '',
            'rate_limit' => $parts[4] ?? '',
        ];
    }

    if ($packages === []) {
        $packages[] = [
            'label' => 'Standar',
            'profile' => 'default',
            'price' => null,
            'description' => '',
            'rate_limit' => '',
        ];
    }

    return $packages;
};

$labels = [
    'l2tp' => 'L2TP',
    'pptp' => 'PPTP',
    'sstp' => 'SSTP',
    'openvpn' => 'OpenVPN',
    'wireguard' => 'WireGuard',
];

$defaultPorts = [
    'l2tp' => 1701,
    'pptp' => 1723,
    'sstp' => 4443,
    'openvpn' => 1194,
    'wireguard' => 51820,
];

$transports = [
    'l2tp' => 'UDP',
    'pptp' => 'TCP + GRE',
    'sstp' => 'TCP / TLS',
    'openvpn' => 'UDP',
    'wireguard' => 'UDP',
];

$protocols = [];

foreach ($labels as $key => $label) {
    $port = (int) env('TUNNEL_' . strtoupper($key) . '_PORT', $defaultPorts[$key]);

    if ($port < 1 || $port > 65535) {
        $port = $defaultPorts[$key];
    }

    $protocols[] = [
        'key' => $key,
        'label' => $label,
        'port' => $port,
        'transport' => $transports[$key],
    ];
}

return [

    /*
    |--------------------------------------------------------------------------
    | Protokol tunnel
    |--------------------------------------------------------------------------
    |
    | Daftar protokol VPN yang didukung. Port bisa diubah lewat env
    | TUNNEL_L2TP_PORT, TUNNEL_PPTP_PORT, TUNNEL_SSTP_PORT,
    | TUNNEL_OPENVPN_PORT, TUNNEL_WIREGUARD_PORT.
    |
    */

    'protocols' => $protocols,

    'wireguard_interface' => (string) env('TUNNEL_WIREGUARD_INTERFACE', 'wg-tunnel'),

    /*
    |--------------------------------------------------------------------------
    | Tunnel servers
    |--------------------------------------------------------------------------
    |
    | Daftar server yang bisa dipilih pengguna saat membuat tunnel. Format env
    | TUNNEL_SERVERS: "Label|host|ip,Label|host|ip". Bagian ip opsional (default
    | sama dengan host). Contoh:
    |
    | TUNNEL_SERVERS="VPS-1|187.77.113.180|187.77.113.180,SG-1|sg1.mikrotikbot.com|103.186.32.12"
    |
    */

    'servers' => $parseServers(env('TUNNEL_SERVERS')),

    /*
    |--------------------------------------------------------------------------
    | Paket / PPP profile
    |--------------------------------------------------------------------------
    |
    | Daftar paket yang bisa dipilih saat membuat tunnel. Format env
    | TUNNEL_PACKAGES: "Label|profile|harga|deskripsi|rate_limit,...".
    | Harga, deskripsi, dan rate_limit opsional; jika harga kosong, dipakai
    | harga global tunnel (Pengaturan Harga). Rate limit memakai format
    | RouterOS, misalnya 5M/5M. Contoh:
    |
    | TUNNEL_PACKAGES="Hemat|hemat|1500|Kecepatan 2 Mbps|3M/3M,Standar|default|2000|Kecepatan 5 Mbps|5M/5M,Premium|premium|4000|Kecepatan 10 Mbps|10M/10M"
    |
    | Nama profile harus sama dengan nama PPP profile di RouterOS. Jalankan
    | php artisan tunnels:sync-profiles agar profile dibuat/diperbarui.
    |
    */

    'packages' => $parsePackages(env('TUNNEL_PACKAGES')),

];
