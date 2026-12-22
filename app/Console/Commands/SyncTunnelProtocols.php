<?php

namespace App\Console\Commands;

use App\Services\RouterosService;
use Illuminate\Console\Command;
use Throwable;

class SyncTunnelProtocols extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tunnels:sync-protocols';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Siapkan server L2TP, PPTP, SSTP, OpenVPN, dan WireGuard di RouterOS secara idempoten';

    public function handle(RouterosService $routeros): int
    {
        if (! $routeros->connect()) {
            $this->error('RouterOS tidak dapat dihubungi. Server protokol tunnel tidak disinkronkan.');

            return self::FAILURE;
        }

        try {
            $report = $routeros->ensureProtocolServers();
        } catch (Throwable $e) {
            $this->error('Gagal menyiapkan server protokol tunnel: ' . $e->getMessage());

            return self::FAILURE;
        }

        foreach ((array) $report as $line) {
            $this->line($line);
        }

        $this->info('Sinkronisasi server protokol tunnel selesai.');

        return self::SUCCESS;
    }
}
