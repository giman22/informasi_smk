<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'nip', 'nama', 'jenis_kelamin', 'telepon'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengajarans(): HasMany
    {
        return $this->hasMany(Pengajaran::class);
    }

    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }
}
