<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use HasFactory;

    public const CATEGORY_LABELS = [
        'auth' => 'Autentikasi',
        'tunnel' => 'Tunnel',
        'topup' => 'Transaksi',
        'profile' => 'Profil',
        'admin' => 'Administrasi',
        'export' => 'Ekspor',
        'routeros' => 'RouterOS',
        'settings' => 'Pengaturan',
        'general' => 'Umum',
    ];

    protected $fillable = [
        'user_id',
        'action',
        'category',
        'description',
        'subject_type',
        'subject_id',
        'meta',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categoryKey(): string
    {
        $category = strtolower((string) $this->category);

        return $category !== '' ? $category : 'general';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORY_LABELS[$this->categoryKey()] ?? ucfirst($this->categoryKey());
    }

    public function categoryIcon(): string
    {
        return match ($this->categoryKey()) {
            'auth' => 'log-in',
            'tunnel' => 'server',
            'topup' => 'credit-card',
            'profile' => 'user',
            'admin' => 'shield',
            'export' => 'download',
            'routeros' => 'cpu',
            'settings' => 'sliders',
            default => 'activity',
        };
    }

    public function categoryBadgeClass(): string
    {
        return match ($this->categoryKey()) {
            'auth' => 'bg-primary-soft text-primary',
            'tunnel' => 'bg-success-soft text-success',
            'topup' => 'bg-warning-soft text-warning',
            'profile' => 'bg-info-soft text-info',
            'admin' => 'bg-purple-soft text-purple',
            'export' => 'bg-teal-soft text-teal',
            'routeros' => 'bg-orange-soft text-orange',
            'settings' => 'bg-primary-soft text-primary',
            default => 'bg-light text-gray-700',
        };
    }

    public function subjectLabel(): ?string
    {
        if (! $this->subject_type || ! $this->subject_id) {
            return null;
        }

        $short = class_basename($this->subject_type);
        $labels = [
            'Tunnel' => 'Tunnel',
            'User' => 'Pengguna',
            'Invoice' => 'Invoice',
        ];

        return ($labels[$short] ?? $short) . ' #' . $this->subject_id;
    }

    public function metaSummary(): ?string
    {
        $meta = $this->meta;

        if (! is_array($meta) || $meta === []) {
            return null;
        }

        $parts = [];

        foreach ($meta as $key => $value) {
            if (count($parts) >= 3) {
                break;
            }

            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $value = $value ? 'ya' : 'tidak';
            } elseif ($value === null || $value === '') {
                $value = '-';
            }

            $parts[] = $key . ': ' . Str::limit((string) $value, 40);
        }

        return implode(' · ', $parts);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('description', 'like', '%' . $term . '%')
                ->orWhere('action', 'like', '%' . $term . '%')
                ->orWhere('ip_address', 'like', '%' . $term . '%')
                ->orWhereHas('user', function ($userQuery) use ($term) {
                    $userQuery->where('name', 'like', '%' . $term . '%')
                        ->orWhere('email', 'like', '%' . $term . '%')
                        ->orWhere('username', 'like', '%' . $term . '%');
                });
        });
    }

    public function scopeCategory($query, ?string $category)
    {
        if (blank($category)) {
            return $query;
        }

        return $query->where('category', $category);
    }
}
