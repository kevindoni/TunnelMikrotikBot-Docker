<?php

namespace App\Console\Commands;

use App\Services\RouterosService;
use App\Support\TunnelPackages;
use Illuminate\Console\Command;
use Throwable;

class SyncTunnelProfiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tunnels:sync-profiles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat atau perbarui PPP profile RouterOS sesuai daftar paket TUNNEL_PACKAGES';

    public function handle(RouterosService $routeros): int
    {
        if (! $routeros->connect()) {
            $this->error('RouterOS tidak dapat dihubungi. PPP profile tidak disinkronkan.');

            return self::FAILURE;
        }

        $packages = TunnelPackages::all();
        $created = 0;
        $updated = 0;
        $unchanged = 0;
        $failed = 0;

        foreach ($packages as $package) {
            try {
                $result = $routeros->syncProfiles([$package]);
            } catch (Throwable $e) {
                $failed++;
                $this->error('Gagal sinkronisasi profile "' . $package['profile'] . '": ' . $e->getMessage());

                continue;
            }

            if (in_array($package['profile'], $result['created'], true)) {
                $created++;
                $this->line('Dibuat   : ' . $package['profile']);
            } elseif (in_array($package['profile'], $result['updated'], true)) {
                $updated++;
                $this->line('Diperbarui: ' . $package['profile']);
            } else {
                $unchanged++;
                $this->line('Tetap    : ' . $package['profile']);
            }
        }

        $this->info(sprintf(
            'Sinkronisasi PPP profile selesai: %d dibuat, %d diperbarui, %d tidak berubah, %d gagal.',
            $created,
            $updated,
            $unchanged,
            $failed
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
