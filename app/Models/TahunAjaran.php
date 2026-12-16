<?php

namespace App\Models;

use App\Enums\Semester;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    use HasFactory;

    protected $fillable = ['nama', 'semester', 'tanggal_mulai', 'tanggal_selesai', 'aktif'];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Hanya satu tahun ajaran yang boleh aktif.
        static::saved(function (TahunAjaran $tahunAjaran) {
            if ($tahunAjaran->aktif) {
                static::whereKeyNot($tahunAjaran->getKey())->where('aktif', true)->update(['aktif' => false]);
            }
        });
    }

    public static function aktif(): ?self
    {
        return static::where('aktif', true)->first();
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    /**
     * Rentang tanggal semester. Bila tanggal belum diisi: ganjil = Juli-Desember, genap = Januari-Juni.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function rentang(): array
    {
        if ($this->tanggal_mulai && $this->tanggal_selesai) {
            return [$this->tanggal_mulai->copy()->startOfDay(), $this->tanggal_selesai->copy()->endOfDay()];
        }

        [$awal, $akhir] = array_map('intval', explode('/', $this->nama) + [1 => null]);
        $akhir = $akhir ?: $awal + 1;

        return $this->semester === Semester::Ganjil
            ? [Carbon::create($awal, 7, 1)->startOfDay(), Carbon::create($awal, 12, 31)->endOfDay()]
            : [Carbon::create($akhir, 1, 1)->startOfDay(), Carbon::create($akhir, 6, 30)->endOfDay()];
    }

    public function getLabelAttribute(): string
    {
        return $this->nama.' '.$this->semester->getLabel();
    }
}
