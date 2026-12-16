<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Guru;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Membuat akun login guru otomatis: email dari nama, password acak (ditampilkan sekali di PDF). */
class AkunGuruService
{
    /**
     * @param  iterable<Guru>|null  $gurus  null = semua guru yang belum punya akun
     * @return array<int, array{nama: string, email: string, password: string}>
     */
    public function buat(?iterable $gurus = null): array
    {
        $gurus ??= Guru::whereNull('user_id')->orderBy('nama')->get();
        $hasil = [];

        DB::transaction(function () use ($gurus, &$hasil) {
            foreach ($gurus as $guru) {
                if ($guru->user_id) {
                    continue;
                }
                $password = self::passwordBaru();
                $user = User::create([
                    'name' => $guru->nama,
                    'email' => $this->emailUnik($guru->nama),
                    'password' => $password,
                    'role' => Role::Guru,
                    'aktif' => true,
                ]);
                $guru->update(['user_id' => $user->id]);
                $hasil[] = ['nama' => $guru->nama, 'email' => $user->email, 'password' => $password];
            }
        });

        return $hasil;
    }

    /** @return array{nama: string, email: string, password: string} */
    public function resetPassword(Guru $guru): array
    {
        if (! $guru->user) {
            return $this->buat([$guru])[0];
        }
        $password = self::passwordBaru();
        $guru->user->update(['password' => $password, 'aktif' => true]);

        return ['nama' => $guru->nama, 'email' => $guru->user->email, 'password' => $password];
    }

    /** "H. Arie Gifary, S.Ikom" -> arie.gifary@smkpag.sch.id */
    public function emailUnik(string $nama): string
    {
        $bersih = Str::before($nama, ',');
        $bersih = preg_replace('/^\s*((hj?|dr|drs|ir|prof)\.\s*)+/i', '', $bersih);
        $kata = array_slice(array_filter(explode(' ', Str::lower(Str::ascii($bersih)))), 0, 2);
        $dasar = trim(preg_replace('/[^a-z0-9.]+/', '', implode('.', $kata)), '.') ?: 'guru';
        $email = $dasar.'@'.self::domain();
        for ($i = 2; User::where('email', $email)->exists(); $i++) {
            $email = $dasar.$i.'@'.self::domain();
        }

        return $email;
    }

    public static function domain(): string
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'sekolah.sch.id';

        return preg_replace('/^(sis|www|app)\./', '', $host);
    }

    /** 8 karakter mudah dibaca (tanpa 0/O/1/l). */
    public static function passwordBaru(): string
    {
        $huruf = 'abcdefghjkmnpqrstuvwxyz';
        $angka = '23456789';
        $p = '';
        for ($i = 0; $i < 5; $i++) {
            $p .= $huruf[random_int(0, strlen($huruf) - 1)];
        }
        for ($i = 0; $i < 3; $i++) {
            $p .= $angka[random_int(0, strlen($angka) - 1)];
        }

        return ucfirst($p);
    }
}
