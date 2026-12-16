<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertemuan extends Model
{
    use HasFactory;

    protected $fillable = ['pengajaran_id', 'tanggal', 'pertemuan_ke', 'materi'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pengajaran(): BelongsTo
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }
}
