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

    /** Logo kecil (JPEG ~160px) untuk PDF, dibuat sekali lalu dipakai ulang; null bila tidak ada logo. */
    public static function logoPdf(): ?string
    {
        $asli = public_path(config('sekolah.logo'));
        if (! is_file($asli)) {
            return null;
        }
        $kecil = storage_path('app/logo-pdf-'.md5_file($asli).'.jpg');
        if (! is_file($kecil) && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring((string) file_get_contents($asli));
            if ($img) {
                $w = imagesx($img);
                $h = imagesy($img);
                $nw = min(160, $w);
                $nh = (int) round($h * $nw / $w);
                $out = imagecreatetruecolor($nw, $nh);
                imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
                imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                @imagejpeg($out, $kecil, 88);
            }
        }
        $pakai = is_file($kecil) ? $kecil : $asli;

        return 'data:image/'.(str_ends_with($pakai, '.jpg') ? 'jpeg' : pathinfo($pakai, PATHINFO_EXTENSION)).';base64,'.base64_encode((string) file_get_contents($pakai));
    }

    public static function lupakan(): void
    {
        self::$cache = null;
    }
}
