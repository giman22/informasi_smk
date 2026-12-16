<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EkskulSiswa extends Model
{
    public const PREDIKAT = ['A' => 'Sangat baik', 'B' => 'Baik', 'C' => 'Cukup', 'D' => 'Kurang'];

    protected $fillable = ['siswa_id', 'tahun_ajaran_id', 'nama', 'predikat', 'keterangan'];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    /** Keterangan rapor otomatis dari predikat. */
    public static function keteranganOtomatis(?string $nama, ?string $predikat): string
    {
        $nama = trim((string) $nama) ?: 'ekstrakurikuler';

        return match ($predikat) {
            'A' => "Sangat baik, aktif dan disiplin mengikuti kegiatan {$nama} serta menunjukkan prestasi yang membanggakan.",
            'B' => "Baik, rutin mengikuti kegiatan {$nama} dan menunjukkan perkembangan yang positif.",
            'C' => "Cukup, perlu meningkatkan kehadiran dan keaktifan dalam kegiatan {$nama}.",
            'D' => "Kurang, perlu bimbingan dan motivasi agar lebih aktif mengikuti kegiatan {$nama}.",
            default => '',
        };
    }

    /** Keterangan yang dicetak: isian wali kelas, atau otomatis bila kosong. */
    public function getKeteranganRaporAttribute(): string
    {
        return trim((string) $this->keterangan) ?: self::keteranganOtomatis($this->nama, $this->predikat);
    }

    /** Apakah teks ini hasil otomatis (boleh ditimpa saat predikat/ekskul diganti). */
    public static function otomatis(?string $teks): bool
    {
        $teks = trim((string) $teks);

        return $teks === '' || (bool) preg_match('/^(Sangat baik|Baik|Cukup|Kurang), /', $teks);
    }
}
