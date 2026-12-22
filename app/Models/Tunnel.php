<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tunnel extends Model
{
    use HasFactory;

    public function getRouteKeyName()
    {
        return 'username';
    }

    protected $fillable = [
        'user_id', 'username', 'password', 'ip_server', 'server', 'profile', 'protocol', 'wg_private_key', 'wg_public_key', 'wg_server_public_key', 'local_addrss', 'ip_tunnel', 'url', 'web', 'api', 'winbox', 'expired', 'status', 'auto_renew', 'to_ports_api',
        'to_ports_winbox',
        'to_ports_web',
    ];

    protected $attributes = [
        'profile' => 'default',
        'protocol' => 'l2tp',
    ];

    protected $hidden = [
        'wg_private_key',
    ];

    protected $casts = [
        'expired' => 'datetime',
        'auto_renew' => 'boolean',
    ];

    public function packageLabel(): string
    {
        return \App\Support\TunnelPackages::label($this->profile);
    }

    public function protocolKey(): string
    {
        $key = strtolower((string) ($this->protocol ?: 'l2tp'));

        return \App\Support\TunnelProtocols::find($key) !== null ? $key : 'l2tp';
    }

    public function protocolLabel(): string
    {
        return \App\Support\TunnelProtocols::label($this->protocolKey());
    }

    /**
     * Script konfigurasi klien sesuai protokol tunnel (L2TP/PPTP/SSTP/OpenVPN/WireGuard).
     */
    public function clientScript(): string
    {
        return \App\Support\TunnelProtocols::clientScript($this);
    }

    public function l2tpScript(): string
    {
        return $this->clientScript();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expired !== null && $this->expired->isPast();
    }

    public function isExpiringSoon(int $days = 7): bool
    {
        return ! $this->isExpired()
            && $this->status === 'aktif'
            && $this->expired !== null
            && $this->expired->lessThanOrEqualTo(now()->addDays($days));
    }

    /**
     * Sisa hari menuju expired. Nilai negatif berarti sudah lewat.
     */
    public function daysRemaining(): int
    {
        if ($this->expired === null) {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($this->expired->copy()->startOfDay(), false);
    }

    public function effectiveStatus(): string
    {
        if ($this->isExpired()) {
            return 'expired';
        }

        return strtolower($this->status ?: 'nonaktif');
    }

    public function statusLabel(): string
    {
        return match ($this->effectiveStatus()) {
            'aktif' => 'Aktif',
            'nonaktif' => 'Nonaktif',
            'expired' => 'Expired',
            default => ucfirst($this->effectiveStatus()),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->effectiveStatus()) {
            'aktif' => 'bg-success-soft text-success',
            'nonaktif' => 'bg-warning-soft text-warning',
            'expired' => 'bg-danger-soft text-danger',
            default => 'bg-light text-gray-700',
        };
    }

    public function expiryBadgeClass(): string
    {
        if ($this->isExpired()) {
            return 'bg-danger-soft text-danger';
        }

        if ($this->isExpiringSoon()) {
            return 'bg-warning-soft text-warning';
        }

        return 'bg-success-soft text-success';
    }

    public function expiryLabel(): string
    {
        if ($this->expired === null) {
            return '-';
        }

        if ($this->isExpired()) {
            return 'Kedaluwarsa ' . abs($this->daysRemaining()) . ' hari lalu';
        }

        $days = $this->daysRemaining();

        return $days <= 0 ? 'Berakhir hari ini' : 'Sisa ' . $days . ' hari';
    }

    public function isAutoRenew(): bool
    {
        return (bool) $this->auto_renew;
    }

    public function netwatchScript(): string
    {
        return '/tool netwatch add host="' . ($this->local_addrss ?? '') . '" interval="00:01:00" comment="' . $this->server . '"';
    }

    public function scopeSearch($query, ?string $term)
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('username', 'like', '%' . $term . '%')
                ->orWhere('server', 'like', '%' . $term . '%')
                ->orWhere('url', 'like', '%' . $term . '%')
                ->orWhere('ip_tunnel', 'like', '%' . $term . '%');
        });
    }

    public function scopeExpired($query)
    {
        return $query->where('expired', '<', now());
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'aktif')->where('expired', '>=', now());
    }
}
