<?php

namespace App\Console\Commands;

use App\Models\Tunnel;
use App\Services\TunnelRenewalService;
use Illuminate\Console\Command;

class ProcessTunnelExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tunnels:process-expiry';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perpanjang otomatis tunnel yang segera berakhir dan nonaktifkan tunnel kedaluwarsa';

    public function handle(TunnelRenewalService $renewal): int
    {
        $threshold = now()->addDay();

        $renewed = 0;
        $failed = 0;

        Tunnel::query()
            ->with('user')
            ->where('status', 'aktif')
            ->where('auto_renew', true)
            ->where('expired', '<=', $threshold)
            ->orderBy('expired')
            ->get()
            ->each(function (Tunnel $tunnel) use ($renewal, &$renewed, &$failed) {
                if (! $tunnel->user) {
                    return;
                }

                $result = $renewal->renew($tunnel, 'auto');

                if ($result['ok']) {
                    $renewed++;
                } else {
                    $failed++;
                }
            });

        $deactivated = $renewal->deactivateExpired();

        $this->info(sprintf(
            'Proses masa aktif selesai: %d diperpanjang otomatis (sesuai harga paket masing-masing), %d gagal (saldo tidak cukup), %d dinonaktifkan karena kedaluwarsa.',
            $renewed,
            $failed,
            $deactivated
        ));

        return self::SUCCESS;
    }
}
