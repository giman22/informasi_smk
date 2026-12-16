<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mapel extends Model
{
    use HasFactory;

    protected $fillable = ['kode', 'nama', 'kelompok', 'kkm', 'urutan'];

    protected function casts(): array
    {
        return ['kkm' => 'integer', 'urutan' => 'integer'];
    }

    public function pengajarans(): HasMany
    {
        return $this->hasMany(Pengajaran::class);
    }
}
