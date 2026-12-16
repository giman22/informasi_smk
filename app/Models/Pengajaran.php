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
        'kkm', 'persen_pg', 'bobot_nh', 'bobot_uts_p', 'bobot_uts_k', 'bobot_uas_p', 'bobot_uas_k',
    ];

    /** Kolom rapor => label, urut seperti di rapor. */
    public const KOLOM_RAPOR = [
        'nh' => 'ulangan harian',
        'uts_p' => 'UTS pengetahuan',
        'uts_k' => 'UTS keterampilan',
        'uas_p' => 'UAS pengetahuan',
        'uas_k' => 'UAS keterampilan',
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

    /** @return array<string, int> bobot kolom rapor (nh, uts_p, uts_k, uas_p, uas_k) */
    public function bobotRapor(): array
    {
        $b = [];
        foreach (array_keys(self::KOLOM_RAPOR) as $k) {
            $b[$k] = (int) ($this->{'bobot_'.$k} ?? 0);
        }

        return $b;
    }

    /** KKM yang dipakai: diatur guru untuk mapel-kelas ini, selain itu KKM mapel. */
    public function kkmBerlaku(): int
    {
        return (int) ($this->kkm ?: ($this->mapel?->kkm ?? 75));
    }

    public function nilaiRapors(): HasMany
    {
        return $this->hasMany(NilaiRapor::class);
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
