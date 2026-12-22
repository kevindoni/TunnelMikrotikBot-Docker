<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'tunnelPrice' => Setting::tunnelPrice(),
            'defaultPrice' => Setting::DEFAULT_TUNNEL_PRICE,
            'minPrice' => Setting::MIN_TUNNEL_PRICE,
            'maxPrice' => Setting::MAX_TUNNEL_PRICE,
            'packages' => array_map(fn (array $package) => $package + [
                'resolved_price' => \App\Support\TunnelPackages::priceForProfile($package['profile']),
            ], \App\Support\TunnelPackages::all()),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'tunnel_price' => [
                'required',
                'integer',
                'min:' . Setting::MIN_TUNNEL_PRICE,
                'max:' . Setting::MAX_TUNNEL_PRICE,
            ],
        ], [
            'tunnel_price.required' => 'Harga tunnel wajib diisi.',
            'tunnel_price.integer' => 'Harga tunnel harus berupa angka bulat.',
            'tunnel_price.min' => 'Harga tunnel minimal Rp. ' . formatRupiah(Setting::MIN_TUNNEL_PRICE) . '.',
            'tunnel_price.max' => 'Harga tunnel maksimal Rp. ' . formatRupiah(Setting::MAX_TUNNEL_PRICE) . '.',
        ]);

        $oldPrice = Setting::tunnelPrice();
        $newPrice = (int) $validated['tunnel_price'];

        Setting::setTunnelPrice($newPrice);

        if ($oldPrice !== $newPrice) {
            ActivityLogger::log(
                'admin.settings_updated',
                'Mengubah harga tunnel dari Rp. ' . formatRupiah($oldPrice) . ' menjadi Rp. ' . formatRupiah($newPrice) . '.',
                [
                    'category' => 'settings',
                    'meta' => [
                        'key' => Setting::KEY_TUNNEL_PRICE,
                        'lama' => $oldPrice,
                        'baru' => $newPrice,
                    ],
                ]
            );

            return redirect()->route('admin.settings')
                ->with('status', 'Harga tunnel berhasil diperbarui menjadi Rp. ' . formatRupiah($newPrice) . '.');
        }

        return redirect()->route('admin.settings')
            ->with('status', 'Tidak ada perubahan pada pengaturan.');
    }
}
