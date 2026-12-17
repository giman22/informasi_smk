<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nilai rapor yang diisi guru: nilai harian manual, esai dan keterampilan UTS/UAS, nilai remedial. */
class NilaiRapor extends Model
{
    public const KOLOM = ['nh', 'uts_esai', 'uts_keterampilan', 'uas_esai', 'uas_keterampilan', 'remedial'];

    protected $fillable = ['pengajaran_id', 'siswa_id', 'nh', 'uts_esai', 'uts_keterampilan', 'uas_esai', 'uas_keterampilan', 'remedial'];

    protected function casts(): array
    {
        return array_fill_keys(self::KOLOM, 'float');
    }

    public function pengajaran(): BelongsTo
    {
        return $this->belongsTo(Pengajaran::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
