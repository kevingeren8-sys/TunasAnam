<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Lowercase letters, digits, dot, underscore or dash; 3-30 characters. */
    public const USERNAME_PATTERN = '/^[a-z0-9._-]{3,30}$/';

    public const USERNAME_RULE_MESSAGE = 'Username 3–30 karakter, hanya huruf kecil, angka, titik, garis bawah atau strip.';

    protected $fillable = [
        'username',
        'role',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->username, 0, 2));
    }

    protected function username(): Attribute
    {
        return Attribute::make(set: fn (string $value) => mb_strtolower(trim($value)));
    }
}
