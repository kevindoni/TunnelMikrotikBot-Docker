<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'phone',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    public function getRouteKeyName()
    {
        return 'phone';
    }
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function latestOfTransactionNotConfirmed()
    {
        return $this->hasOne(Invoice::class)->latestOfMany()->whereNull('paid_at');
    }

    public function latestOfTransactionConfirmed()
    {
        return $this->hasOne(Invoice::class)->latestOfMany()->whereNotNull('paid_at');
    }

    public function latestOfTransaction()
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function tunnels()
    {
        return $this->hasMany(Tunnel::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function hasRole(string $role): bool
    {
        $role = strtolower($role);

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(fn ($item) => strtolower($item->name) === $role);
        }

        return $this->roles()->whereRaw('LOWER(name) = ?', [$role])->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isModerator(): bool
    {
        return $this->hasRole('moderator');
    }

    public function roleLabel(): string
    {
        if ($this->isAdmin()) {
            return 'Administrator';
        }

        if ($this->isModerator()) {
            return 'Moderator';
        }

        return 'Member';
    }

    public function isOnline(): bool
    {
        return false;
    }
}
