<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'aktif' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->aktif;
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    /** Anak-anak dari akun orang tua. */
    public function anak(): HasMany
    {
        return $this->hasMany(Siswa::class, 'ortu_user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isGuru(): bool
    {
        return $this->role === Role::Guru;
    }

    public function isSiswaAtauOrtu(): bool
    {
        return in_array($this->role, [Role::Siswa, Role::Ortu], true);
    }

    public function isWaliKelas(): bool
    {
        return $this->isGuru() && $this->guru?->kelasWali()->exists();
    }

    /**
     * ID kelas yang boleh dilihat rekapnya (absensi, leger, rapor).
     * Admin: semua kelas (null). Guru: kelas walinya. Lainnya: tidak ada.
     *
     * @return array<int>|null
     */
    public function kelasYangDiwalikan(): ?array
    {
        if ($this->isAdmin()) {
            return null;
        }

        return $this->guru?->kelasWali()->pluck('id')->all() ?? [];
    }

    /**
     * Siswa yang datanya boleh dilihat oleh akun siswa / orang tua.
     *
     * @return array<int>
     */
    public function siswaTerkaitIds(): array
    {
        return match ($this->role) {
            Role::Siswa => $this->siswa ? [$this->siswa->id] : [],
            Role::Ortu => $this->anak()->pluck('id')->all(),
            default => [],
        };
    }
}
