<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Jumlah sakit / izin / alpa siswa di rapor, diisi wali kelas. */
class KehadiranRapor extends Model
{
    protected $fillable = ['siswa_id', 'tahun_ajaran_id', 'sakit', 'izin', 'alpa'];

    protected function casts(): array
    {
        return ['sakit' => 'integer', 'izin' => 'integer', 'alpa' => 'integer'];
    }
}
