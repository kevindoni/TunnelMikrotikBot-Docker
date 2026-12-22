<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const KEY_TUNNEL_PRICE = 'tunnel_price';

    public const DEFAULT_TUNNEL_PRICE = 5000;

    public const MIN_TUNNEL_PRICE = 500;

    public const MAX_TUNNEL_PRICE = 10000000;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        try {
            $value = static::query()->whereKey($key)->value('value');
        } catch (\Throwable $e) {
            return $default;
        }

        return $value === null ? $default : $value;
    }

    public static function set(string $key, $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );
    }

    public static function tunnelPrice(): int
    {
        $value = static::get(self::KEY_TUNNEL_PRICE, self::DEFAULT_TUNNEL_PRICE);

        if (! is_numeric($value)) {
            return self::DEFAULT_TUNNEL_PRICE;
        }

        $price = (int) $value;

        return $price > 0 ? $price : self::DEFAULT_TUNNEL_PRICE;
    }

    public static function setTunnelPrice(int $price): void
    {
        static::set(self::KEY_TUNNEL_PRICE, $price);
    }
}
