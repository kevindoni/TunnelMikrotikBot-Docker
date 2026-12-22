<?php

namespace App\Support;

use App\Models\Setting;

class TunnelPackages
{
    /**
     * Semua paket/profile PPP yang tersedia dari config.
     *
     * @return array<int, array{label: string, profile: string, price: ?int, description: string, rate_limit: string}>
     */
    public static function all(): array
    {
        $configured = config('tunnel.packages', []);
        $packages = [];
        $seen = [];

        if (is_array($configured)) {
            foreach ($configured as $package) {
                if (! is_array($package)) {
                    continue;
                }

                $label = trim((string) ($package['label'] ?? ''));
                $profile = trim((string) ($package['profile'] ?? ''));

                if ($label === '' || $profile === '' || isset($seen[$profile])) {
                    continue;
                }

                $rawPrice = $package['price'] ?? null;
                $price = $rawPrice !== null && is_numeric($rawPrice) && (int) $rawPrice > 0
                    ? (int) $rawPrice
                    : null;

                $seen[$profile] = true;
                $packages[] = [
                    'label' => $label,
                    'profile' => $profile,
                    'price' => $price,
                    'description' => trim((string) ($package['description'] ?? '')),
                    'rate_limit' => trim((string) ($package['rate_limit'] ?? '')),
                ];
            }
        }

        if ($packages === []) {
            return [[
                'label' => 'Standar',
                'profile' => 'default',
                'price' => null,
                'description' => '',
                'rate_limit' => '',
            ]];
        }

        return $packages;
    }

    /**
     * @return array{label: string, profile: string, price: ?int, description: string, rate_limit: string}|null
     */
    public static function find(?string $profile): ?array
    {
        if ($profile === null || $profile === '') {
            return null;
        }

        foreach (static::all() as $package) {
            if ($package['profile'] === $profile) {
                return $package;
            }
        }

        return null;
    }

    /**
     * @return array{label: string, profile: string, price: ?int, description: string, rate_limit: string}
     */
    public static function default(): array
    {
        return static::all()[0];
    }

    /**
     * Harga paket; bila paket tidak punya harga khusus, pakai harga global.
     */
    public static function priceForProfile(?string $profile): int
    {
        $package = static::find($profile);
        $price = $package['price'] ?? null;

        if (is_int($price) && $price > 0) {
            return $price;
        }

        return Setting::tunnelPrice();
    }

    /**
     * Harga termurah dari seluruh paket yang tersedia.
     */
    public static function minPrice(): int
    {
        $prices = array_map(
            fn (array $package) => static::priceForProfile($package['profile']),
            static::all()
        );

        return $prices === [] ? Setting::tunnelPrice() : min($prices);
    }

    public static function label(?string $profile): string
    {
        $package = static::find($profile);

        if ($package !== null) {
            return $package['label'];
        }

        return $profile !== null && $profile !== '' ? $profile : static::default()['label'];
    }
}
