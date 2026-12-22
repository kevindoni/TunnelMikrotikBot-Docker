<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    public const DESCRIPTION_TOPUP = 'Topup Saldo';
    public const DESCRIPTION_PURCHASE = 'Order Layanan Tunnel';
    public const DESCRIPTION_RENEWAL = 'Order Perpanjangan Tunnel';

    public const DESCRIPTION_LABELS = [
        self::DESCRIPTION_TOPUP => 'Topup saldo',
        self::DESCRIPTION_PURCHASE => 'Pembelian tunnel',
        self::DESCRIPTION_RENEWAL => 'Perpanjangan tunnel',
    ];

    protected $fillable = ['user_id', 'reference', 'method', 'merchant_ref', 'amount', 'total_amount', 'paid_at', 'status', 'description'];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function getRouteKeyName()
    {
        return 'reference';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'PAID' && $this->paid_at !== null;
    }

    public function isUnpaid(): bool
    {
        return $this->status === 'UNPAID';
    }

    public function isTopup(): bool
    {
        return $this->description === self::DESCRIPTION_TOPUP;
    }

    public function isRenewal(): bool
    {
        return $this->description === self::DESCRIPTION_RENEWAL;
    }

    public function descriptionLabel(): string
    {
        return self::DESCRIPTION_LABELS[$this->description] ?? 'Pembelian tunnel';
    }

    /**
     * Cari invoice berdasarkan data mentah maupun label yang tampil di UI
     * (mis. "pembelian", "perpanjangan", "topup").
     */
    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $needle = mb_strtolower($term);
        $matchedDescriptions = [];

        foreach (self::DESCRIPTION_LABELS as $description => $label) {
            if (mb_strpos(mb_strtolower($label), $needle) !== false) {
                $matchedDescriptions[] = $description;
            }
        }

        return $query->where(function ($q) use ($term, $matchedDescriptions) {
            $q->where('reference', 'like', '%' . $term . '%')
                ->orWhere('merchant_ref', 'like', '%' . $term . '%')
                ->orWhere('description', 'like', '%' . $term . '%')
                ->orWhere('method', 'like', '%' . $term . '%');

            if ($matchedDescriptions !== []) {
                $q->orWhereIn('description', $matchedDescriptions);
            }
        });
    }

    public function statusBadgeClass(): string
    {
        return match (strtoupper((string) $this->status)) {
            'PAID' => 'bg-success-soft text-success',
            'UNPAID' => 'bg-warning-soft text-warning',
            'EXPIRED' => 'bg-danger-soft text-danger',
            default => 'bg-light text-gray-700',
        };
    }

    public function signedAmount(): float
    {
        if ($this->total_amount !== null) {
            return (float) $this->total_amount;
        }

        if ($this->isPaid() && $this->isTopup()) {
            return (float) $this->amount;
        }

        return 0.0;
    }
}
