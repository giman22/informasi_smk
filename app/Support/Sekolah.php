<?php

namespace App\Support;

use App\Models\Pengaturan;

/** Identitas sekolah: isian menu Pengaturan > Identitas Sekolah, bila kosong dari config/.env. */
class Sekolah
{
    public const KOLOM = [
        'yayasan' => 'Nama yayasan (baris atas kop)',
        'nama' => 'Nama sekolah',
        'akreditasi' => 'Akreditasi',
        'program' => 'Program keahlian',
        'alamat' => 'Alamat',
        'kota' => 'Kota (tempat tanda tangan)',
        'kepala' => 'Nama kepala sekolah',
        'kepala_nip' => 'NIP / NUPTK kepala sekolah',
    ];

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    public static function get(string $kunci): ?string
    {
        if (self::$cache === null) {
            self::$cache = Pengaturan::where('kunci', 'like', 'sekolah.%')->pluck('nilai', 'kunci')->all();
        }
        $v = self::$cache['sekolah.'.$kunci] ?? null;

        return $v !== null && $v !== '' ? $v : config('sekolah.'.$kunci);
    }

    public static function lupakan(): void
    {
        self::$cache = null;
    }
}
