<?php

namespace App\Models;

use App\Enums\AdminFlag;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Filament\Models\Contracts\HasName;


class User extends Authenticatable implements FilamentUser, HasName
{
    use HasApiTokens, HasFactory, Notifiable;

    public const SUPER_ADMIN = 15;

    protected $table = 'users';
    public $timestamps = false;

    protected $fillable = [
        'imie',
        'nazwisko',
        'login',
        'email',
        'password',
        'rokur',
        'data', 'miasto',
        'klub',
        'admin',
        'isteacher',
        'idopiekuna',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isSuperAdmin();
    }

    public function isSuperAdmin(): bool
    {
        return (int) $this->admin === self::SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return ((int) $this->admin & AdminFlag::Admin->value) !== 0;
    }

    public function isJudge(): bool
    {
        $mask = AdminFlag::Judge->value | AdminFlag::JudgeAlternate->value | AdminFlag::Admin->value;

        return ((int) $this->admin & $mask) !== 0;
    }

    public function isGuardianOf(User $other): bool
    {
        return (int) $other->idopiekuna === (int) $this->id;
    }

    public function getFilamentName(): string
    {
        return trim(($this->imie ?? '') . ' ' . ($this->nazwisko ?? ''));
    }
}
