<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan wali kelas yang ditulis/diubah sendiri (menggantikan catatan otomatis). */
class CatatanRapor extends Model
{
    protected $fillable = ['siswa_id', 'tahun_ajaran_id', 'catatan'];
}
