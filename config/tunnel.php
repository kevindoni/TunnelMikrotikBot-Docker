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

return [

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

];
