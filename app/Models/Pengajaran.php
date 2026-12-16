<?php

namespace App\Models;

use App\Enums\JenisPenilaian;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengajaran extends Model
{
    use HasFactory;

    protected $fillable = [
        'guru_id', 'mapel_id', 'kelas_id',
        'bobot_tugas', 'bobot_ulangan_harian', 'bobot_uts', 'bobot_uas', 'bobot_praktik',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pertemuans(): HasMany
    {
        return $this->hasMany(Pertemuan::class);
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(Penilaian::class);
    }

    /** @return array<string, int> bobot per jenis penilaian (nilai enum => persen) */
    public function bobot(): array
    {
        $bobot = [];
        foreach (JenisPenilaian::cases() as $jenis) {
            $bobot[$jenis->value] = (int) $this->{$jenis->kolomBobot()};
        }

        return $bobot;
    }

    public function totalBobot(): int
    {
        return array_sum($this->bobot());
    }

    public function getLabelAttribute(): string
    {
        return "{$this->mapel?->nama} - {$this->kelas?->nama}";
    }
}
