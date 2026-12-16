<?php

namespace App\Models;

use App\Enums\JenisPenilaian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penilaian extends Model
{
    use HasFactory;

    protected $fillable = ['pengajaran_id', 'jenis', 'judul', 'tanggal', 'ref'];

    protected function casts(): array
    {
        return ['jenis' => JenisPenilaian::class, 'tanggal' => 'date'];
    }

    public function pengajaran(): BelongsTo
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
