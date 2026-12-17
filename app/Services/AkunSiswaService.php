<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Membuat akun login siswa massal. Username = NIS (atau NISN bila NIS kosong),
 * disimpan sebagai email "<nis>@siswa.<domain>" supaya unik; di halaman login
 * siswa cukup mengetik NIS-nya. Password acak hanya tampil sekali di PDF/Excel.
 */
class AkunSiswaService
{
    /**
     * @param  iterable<Siswa>  $siswas
     * @return array{akun: array<int, array{nama: string, kelas: string, nis: string, username: string, email: string, password: string}>, dilewati: array<int, string>}
     */
    public function buat(iterable $siswas): array
    {
        $akun = [];
        $dilewati = [];

        DB::transaction(function () use ($siswas, &$akun, &$dilewati) {
            foreach ($siswas as $siswa) {
                if ($siswa->user_id) {
                    continue;
                }
                $username = self::username($siswa);
                if ($username === null) {
                    $dilewati[] = $siswa->nama;

                    continue;
                }
                $password = AkunGuruService::passwordBaru();
                $email = $this->emailUnik($username);
                $user = User::create([
                    'name' => $siswa->nama,
                    'email' => $email,
                    'password' => $password,
                    'role' => Role::Siswa,
                    'aktif' => true,
                ]);
                $siswa->update(['user_id' => $user->id]);
                $akun[] = $this->baris($siswa, $user, $password);
            }
        });

        return ['akun' => $akun, 'dilewati' => $dilewati];
    }

    /**
     * Reset password (akun yang belum ada sekalian dibuat).
     *
     * @param  iterable<Siswa>  $siswas
     * @return array{akun: array<int, array{nama: string, kelas: string, nis: string, username: string, email: string, password: string}>, dilewati: array<int, string>}
     */
    public function resetPassword(iterable $siswas): array
    {
        $baru = [];
        $akun = [];

        DB::transaction(function () use ($siswas, &$baru, &$akun) {
            foreach ($siswas as $siswa) {
                if (! $siswa->user) {
                    $baru[] = $siswa;

                    continue;
                }
                $password = AkunGuruService::passwordBaru();
                $siswa->user->update(['password' => $password, 'aktif' => true]);
                $akun[] = $this->baris($siswa, $siswa->user, $password);
            }
        });

        $hasil = $this->buat($baru);

        return ['akun' => [...$akun, ...$hasil['akun']], 'dilewati' => $hasil['dilewati']];
    }

    /** Username login siswa: NIS, atau NISN bila NIS kosong. */
    public static function username(Siswa $siswa): ?string
    {
        foreach ([$siswa->nis, $siswa->nisn] as $nomor) {
            $nomor = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) $nomor);
            if ($nomor !== '') {
                return strtolower($nomor);
            }
        }

        return null;
    }

    public static function domainSiswa(): string
    {
        return 'siswa.'.AkunGuruService::domain();
    }

    /**
     * Ubah input login tanpa "@" (NIS/NISN) menjadi email akun siswa.
     * Mengembalikan input apa adanya bila bukan NIS yang dikenal.
     */
    public static function emailDariLogin(string $login): string
    {
        $login = trim($login);
        if ($login === '' || str_contains($login, '@')) {
            return $login;
        }

        $email = Siswa::query()
            ->whereNotNull('user_id')
            ->where(fn ($q) => $q->where('nis', $login)->orWhere('nisn', $login))
            ->with('user')
            ->get()
            ->map(fn (Siswa $s) => $s->user?->email)
            ->filter()
            ->first();

        return $email ?? strtolower($login).'@'.self::domainSiswa();
    }

    private function emailUnik(string $username): string
    {
        $email = $username.'@'.self::domainSiswa();
        for ($i = 2; User::where('email', $email)->exists(); $i++) {
            $email = $username.'-'.$i.'@'.self::domainSiswa();
        }

        return $email;
    }

    /** @return array{nama: string, kelas: string, nis: string, username: string, email: string, password: string} */
    private function baris(Siswa $siswa, User $user, string $password): array
    {
        $domain = '@'.self::domainSiswa();
        $username = str_ends_with($user->email, $domain) && ! str_contains(substr($user->email, 0, -strlen($domain)), '-')
            ? substr($user->email, 0, -strlen($domain))
            : $user->email;

        return [
            'nama' => $siswa->nama,
            'kelas' => (string) $siswa->kelas?->nama,
            'nis' => (string) ($siswa->nis ?: $siswa->nisn),
            'username' => $username,
            'email' => $user->email,
            'password' => $password,
        ];
    }
}
