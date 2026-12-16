<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Master ekstrakurikuler sekolah. */
class Ekskul extends Model
{
    protected $fillable = ['nama', 'pembina', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
