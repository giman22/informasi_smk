<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan aplikasi sederhana (kunci => nilai). */
class Pengaturan extends Model
{
    protected $fillable = ['kunci', 'nilai'];

    public static function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        $nilai = static::where('kunci', $kunci)->value('nilai');

        return $nilai === null ? $bawaan : $nilai;
    }

    public static function simpan(string $kunci, ?string $nilai): void
    {
        static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }
}
