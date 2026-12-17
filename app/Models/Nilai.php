<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nilai extends Model
{
    use HasFactory;

    protected $fillable = ['penilaian_id', 'siswa_id', 'nilai', 'nilai_cbt'];

    protected function casts(): array
    {
        return ['nilai' => 'float', 'nilai_cbt' => 'float'];
    }

    /** Nilai sudah diubah guru sehingga berbeda dari nilai asli CBT. */
    public function diubahDariCbt(): bool
    {
        return $this->nilai_cbt !== null ? $this->nilai === null || abs($this->nilai - $this->nilai_cbt) > 0.001 : $this->nilai !== null;
    }

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
