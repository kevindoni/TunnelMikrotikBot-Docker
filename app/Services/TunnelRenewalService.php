<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Tunnel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TunnelRenewalService
{
    public const RENEWAL_DESCRIPTION = 'Order Perpanjangan Tunnel';

    public function price(): int
    {
        return Setting::tunnelPrice();
    }

    public function priceFor(Tunnel $tunnel): int
    {
        return \App\Support\TunnelPackages::priceForProfile($tunnel->profile);
    }

    public function saldo(Tunnel $tunnel): float
    {
        $debit = (float) $tunnel->user->invoices()->where('total_amount', '>=', 0)->sum('total_amount');
        $credit = (float) $tunnel->user->invoices()->where('total_amount', '<', 0)->sum('total_amount');

        return $debit + $credit;
    }

    /**
     * Tanggal kedaluwarsa baru: ditumpuk dari expired terakhir bila masih aktif,
     * atau dihitung dari sekarang bila tunnel sudah kedaluwarsa.
     */
    public function nextExpiry(Tunnel $tunnel): Carbon
    {
        $base = ($tunnel->expired !== null && $tunnel->expired->isFuture())
            ? $tunnel->expired->copy()
            : now();

        return $base->addMonthNoOverflow();
    }

    /**
     * Proses perpanjangan tunnel (manual atau otomatis oleh scheduler).
     *
     * @return array{ok: bool, reason: ?string, price: int, saldo: float, previous_expired: ?Carbon, next_expired: ?Carbon}
     */
    public function renew(Tunnel $tunnel, string $trigger = 'manual'): array
    {
        $price = $this->priceFor($tunnel);

        $result = DB::transaction(function () use ($tunnel, $price) {
            // Kunci baris tunnel agar dua permintaan perpanjangan bersamaan tidak memotong saldo dua kali.
            $locked = Tunnel::query()->with('user')->lockForUpdate()->find($tunnel->id);

            if (! $locked || ! $locked->user) {
                return null;
            }

            $saldo = $this->saldo($locked);
            $previous = $locked->expired?->copy();

            if ($saldo < $price) {
                return [
                    'ok' => false,
                    'reason' => 'saldo',
                    'tunnel' => $locked,
                    'price' => $price,
                    'saldo' => $saldo,
                    'previous_expired' => $previous,
                    'next_expired' => null,
                ];
            }

            $next = $this->nextExpiry($locked);

            $locked->update([
                'expired' => $next,
                'status' => 'aktif',
            ]);

            $locked->user->invoices()->create([
                'total_amount' => -$price,
                'amount' => $price,
                'reference' => 'TR' . now()->format('YmdHis') . strtoupper(Str::random(4)),
                'merchant_ref' => 'TINV-R' . now()->format('YmdHis') . strtoupper(Str::random(4)),
                'description' => self::RENEWAL_DESCRIPTION,
                'status' => 'PAID',
                'method' => 'SALDO AKUN',
                'paid_at' => now(),
            ]);

            return [
                'ok' => true,
                'reason' => null,
                'tunnel' => $locked,
                'price' => $price,
                'saldo' => $saldo - $price,
                'previous_expired' => $previous,
                'next_expired' => $next,
            ];
        });

        if ($result === null) {
            return [
                'ok' => false,
                'reason' => 'not_found',
                'price' => $price,
                'saldo' => 0.0,
                'previous_expired' => null,
                'next_expired' => null,
            ];
        }

        $target = $result['tunnel'];

        if (! $result['ok']) {
            ActivityLogger::log(
                $trigger === 'auto' ? 'tunnel.auto_renew_failed' : 'tunnel.renew_failed',
                ($trigger === 'auto' ? 'Perpanjangan otomatis tunnel ' : 'Percobaan memperpanjang tunnel ')
                    . $target->username . ' gagal karena saldo tidak mencukupi.',
                [
                    'user' => $target->user,
                    'subject' => $target,
                    'category' => 'tunnel',
                    'meta' => [
                        'username' => $target->username,
                        'alasan' => 'saldo tidak cukup',
                        'saldo' => $result['saldo'],
                        'biaya' => $result['price'],
                    ],
                ]
            );

            unset($result['tunnel']);

            return $result;
        }

        $next = $result['next_expired'];

        ActivityLogger::log(
            $trigger === 'auto' ? 'tunnel.auto_renewed' : 'tunnel.renewed',
            ($trigger === 'auto' ? 'Memperpanjang otomatis tunnel ' : 'Memperpanjang tunnel ')
                . $target->username . ' hingga ' . $next->format('d M Y H:i') . '.',
            [
                'user' => $target->user,
                'subject' => $target,
                'category' => 'tunnel',
                'meta' => [
                    'username' => $target->username,
                    'biaya' => 'Rp. ' . formatRupiah($result['price']),
                    'expired_lama' => $result['previous_expired']?->format('Y-m-d H:i:s') ?? '-',
                    'expired_baru' => $next->format('Y-m-d H:i:s'),
                ],
            ]
        );

        unset($result['tunnel']);

        return $result;
    }

    /**
     * Nonaktifkan tunnel yang sudah melewati masa aktif dan tidak berhasil diperpanjang.
     */
    public function deactivateExpired(): int
    {
        $count = 0;

        Tunnel::query()
            ->with('user')
            ->where('status', 'aktif')
            ->where('expired', '<', now())
            ->orderBy('expired')
            ->get()
            ->each(function (Tunnel $tunnel) use (&$count) {
                $tunnel->update(['status' => 'nonaktif']);
                $count++;

                ActivityLogger::log(
                    'tunnel.expired',
                    'Tunnel ' . $tunnel->username . ' telah kedaluwarsa dan dinonaktifkan otomatis.',
                    [
                        'user' => $tunnel->user,
                        'subject' => $tunnel,
                        'category' => 'tunnel',
                        'meta' => [
                            'username' => $tunnel->username,
                            'expired' => $tunnel->expired?->format('Y-m-d H:i:s') ?? '-',
                        ],
                    ]
                );
            });

        return $count;
    }
}
