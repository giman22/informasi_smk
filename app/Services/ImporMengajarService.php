<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\NilaiRapor;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor pembagian mengajar dari teks, satu baris per tugas:
 *
 *   Nama Guru ; Mapel ; X RPL, X BDP     -> guru mengajar mapel di kelas-kelas itu
 *   WALI ; Nama Guru ; XI RPL            -> wali kelas
 *   GURU ; Nama Guru                     -> guru tanpa jam mengajar (mis. kepala sekolah)
 *
 * Mapel dicocokkan dengan nama atau kode; kelas dengan nama di tahun ajaran aktif.
 * Pembagian mengajar yang sudah ada (mis. dari CBT) diperbarui gurunya, bukan dibuat dobel.
 */
class ImporMengajarService
{
    /** @return array{ok: bool, guru_baru: array, mapel_baru: array, dibuat: int, diperbarui: int, wali: int, catatan: array, galat: array} */
    public function impor(string $teks, bool $cobaSaja = false): array
    {
        $r = ['ok' => true, 'guru_baru' => [], 'mapel_baru' => [], 'dibuat' => 0, 'diperbarui' => 0, 'wali' => 0, 'catatan' => [], 'galat' => []];
        $ta = TahunAjaran::aktif();
        if (! $ta) {
            $r['ok'] = false;
            $r['galat'][] = 'Belum ada tahun ajaran aktif.';

            return $r;
        }
        $kelas = Kelas::where('tahun_ajaran_id', $ta->id)->get()->keyBy(fn ($k) => self::kunci($k->nama));

        DB::beginTransaction();
        try {
            foreach (preg_split('/\R/', $teks) as $no => $baris) {
                $baris = trim($baris);
                if ($baris === '' || str_starts_with($baris, '#')) {
                    continue;
                }
                $kol = array_map('trim', explode(';', $baris));
                $tanda = Str::upper($kol[0]);
                $nb = 'Baris '.($no + 1);

                if ($tanda === 'GURU') {
                    $this->guru($kol[1] ?? '', $r);

                    continue;
                }
                if ($tanda === 'WALI') {
                    $k = $kelas->get(self::kunci($kol[2] ?? ''));
                    if (! $k || trim($kol[1] ?? '') === '') {
                        $r['galat'][] = "{$nb}: kelas \"".($kol[2] ?? '').'" tidak ditemukan.';

                        continue;
                    }
                    $k->update(['wali_kelas_id' => $this->guru($kol[1], $r)->id]);
                    $r['wali']++;

                    continue;
                }
                if (count($kol) < 3 || $kol[0] === '' || $kol[1] === '') {
                    $r['galat'][] = "{$nb}: format harus  Nama Guru ; Mapel ; Kelas, Kelas";

                    continue;
                }

                $guru = $this->guru($kol[0], $r);
                $kandidat = $this->mapel($kol[1], $r);
                foreach (array_filter(array_map('trim', explode(',', $kol[2]))) as $namaKelas) {
                    $k = $kelas->get(self::kunci($namaKelas));
                    if (! $k) {
                        $r['galat'][] = "{$nb}: kelas \"{$namaKelas}\" tidak ditemukan.";

                        continue;
                    }
                    $p = Pengajaran::where('kelas_id', $k->id)->whereIn('mapel_id', $kandidat->pluck('id'))->orderBy('id')->first();
                    if ($p) {
                        if ($p->guru_id && $p->guru_id !== $guru->id) {
                            $lama = Guru::find($p->guru_id)?->nama;
                            $r['catatan'][] = "{$kol[1]} {$k->nama}: guru {$lama} diganti {$guru->nama}.";
                        }
                        $p->update(['guru_id' => $guru->id]);
                        $r['diperbarui']++;
                    } else {
                        Pengajaran::create(['guru_id' => $guru->id, 'mapel_id' => $kandidat->first()->id, 'kelas_id' => $k->id]);
                        $r['dibuat']++;
                    }
                }
            }
            $cobaSaja ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $r['ok'] = false;
            $r['galat'][] = $e->getMessage();
        }

        return $r;
    }

    private function guru(string $nama, array &$r): Guru
    {
        $nama = preg_replace('/\s+/', ' ', trim($nama));
        $g = Guru::whereRaw('LOWER(nama) = ?', [Str::lower($nama)])->first();
        if (! $g) {
            $g = Guru::create(['nama' => $nama]);
            $r['guru_baru'][] = $nama;
        }

        return $g;
    }

    /** Mapel dengan nama/kode itu (bisa lebih dari satu bila dobel); dibuat bila belum ada. */
    private function mapel(string $nama, array &$r)
    {
        $nama = preg_replace('/\s+/', ' ', trim($nama));
        $ada = Mapel::whereRaw('LOWER(nama) = ?', [Str::lower($nama)])->orWhereRaw('LOWER(kode) = ?', [Str::lower($nama)])->get();
        if ($ada->isNotEmpty()) {
            return $ada;
        }
        $dasar = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nama)) ?: 'MAPEL', 16, ''));
        $kode = $dasar;
        for ($i = 2; Mapel::where('kode', $kode)->exists(); $i++) {
            $kode = $dasar.$i;
        }
        $r['mapel_baru'][] = $nama;

        return collect([Mapel::create(['kode' => $kode, 'nama' => $nama])]);
    }

    private static function kunci(string $s): string
    {
        return Str::lower(preg_replace('/\s+/', ' ', trim($s)));
    }

    /**
     * Gabungkan mapel dobel: semua pembagian mengajar, nilai, dan absensi dari $dari pindah ke $ke, lalu $dari dihapus.
     *
     * @return array{dipindah: int, digabung: int}
     */
    public function gabungMapel(Mapel $dari, Mapel $ke): array
    {
        abort_if($dari->is($ke), 422, 'Mapel sama.');
        $hasil = ['dipindah' => 0, 'digabung' => 0];

        DB::transaction(function () use ($dari, $ke, &$hasil) {
            foreach (Pengajaran::where('mapel_id', $dari->id)->get() as $p) {
                $target = Pengajaran::where('mapel_id', $ke->id)->where('kelas_id', $p->kelas_id)->first();
                if (! $target) {
                    $p->update(['mapel_id' => $ke->id]);
                    $hasil['dipindah']++;

                    continue;
                }
                $p->penilaians()->update(['pengajaran_id' => $target->id]);
                $p->pertemuans()->update(['pengajaran_id' => $target->id]);
                foreach (NilaiRapor::where('pengajaran_id', $p->id)->get() as $nr) {
                    $t = NilaiRapor::firstOrNew(['pengajaran_id' => $target->id, 'siswa_id' => $nr->siswa_id]);
                    foreach (NilaiRapor::KOLOM as $k) {
                        $t->{$k} ??= $nr->{$k};
                    }
                    $t->save();
                    $nr->delete();
                }
                if (! $target->guru_id && $p->guru_id) {
                    $target->update(['guru_id' => $p->guru_id]);
                }
                $p->delete();
                $hasil['digabung']++;
            }
            $dari->delete();
        });

        return $hasil;
    }
}
