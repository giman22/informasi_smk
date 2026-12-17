# Sistem Informasi SMK

Aplikasi nilai dan absensi untuk SMK, dibuat dengan **Laravel 12**, **Filament 5**, dan **MySQL**.

## Fitur versi 1

- **Data master**: tahun ajaran & semester, jurusan (kompetensi keahlian), kelas + wali kelas, mata pelajaran (KKM, kelompok, urutan rapor), guru, siswa (data orang tua), pengguna.
- **Pembagian mengajar**: guru X mengajar mapel Y di kelas Z, lengkap dengan **bobot nilai** (tugas, ulangan harian, UTS, UAS, praktik; total wajib 100%).
- **Input absensi** per pertemuan: semua siswa kelas otomatis muncul dengan status Hadir, guru cukup mengubah yang Sakit / Izin / Alpa.
- **Input nilai** per kegiatan (misal "Tugas 1", "UH Bab 2", "UTS"): satu layar untuk seluruh siswa kelas.
- **Nilai akhir otomatis**: rata-rata tiap komponen × bobot. Komponen yang belum ada nilainya tidak ikut dihitung, jadi nilai tetap wajar di tengah semester.
- **Rekap absensi** harian, bulanan, semester, atau rentang tanggal; bisa diunduh ke Excel.
- **Leger nilai** per kelas (jumlah, rata-rata, ranking, nilai di bawah KKM ditandai merah); unduh Excel atau PDF.
- **Rapor PDF** per siswa (nilai per komponen, nilai akhir, predikat, ketidakhadiran, tanda tangan wali kelas).
- **Hak akses**:
  | Peran | Akses |
  |---|---|
  | Admin (TU) | Semua menu |
  | Guru | Input absensi & nilai untuk mapel yang diajarnya, lihat pembagian mengajarnya |
  | Wali kelas (guru yang ditunjuk di data kelas) | + rekap absensi, leger, daftar siswa, dan rapor kelasnya |
  | Siswa / Orang tua | Halaman "Nilai & Absensi" (hanya baca) dan unduh rapor sendiri / anaknya |

Notifikasi WhatsApp ke orang tua saat siswa alpa direncanakan untuk tahap 2.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `xml`
- Composer 2
- MySQL 8 / MariaDB 10.6+

## Instalasi

```bash
git clone https://github.com/giman22/informasi_smk.git
cd informasi_smk
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database dan identitas sekolah di `.env`:

```
DB_DATABASE=informasi_smk
DB_USERNAME=root
DB_PASSWORD=

SEKOLAH_NAMA="SMK Negeri 1 ..."
SEKOLAH_ALAMAT="Jl. ..."
SEKOLAH_KOTA="..."

ADMIN_EMAIL=admin@sekolah.test
ADMIN_PASSWORD=ganti-password-ini
```

Buat tabel dan akun admin:

```bash
php artisan migrate --seed
php artisan serve
```

Buka `http://localhost:8000/admin` lalu login dengan `ADMIN_EMAIL` / `ADMIN_PASSWORD`.

### Data contoh (opsional)

```bash
php artisan migrate:fresh --seeder=DemoSeeder --seed
```

Berisi 1 kelas (X TKJ 1), 10 siswa, 7 mapel, absensi dan nilai acak. Semua akun contoh memakai password `password`:
`admin@sekolah.test`, `budi@sekolah.test` (guru & wali kelas), `siti@sekolah.test` (guru), `siswa1@sekolah.test`, `ortu1@sekolah.test`.
**Jangan jalankan DemoSeeder di server produksi.**

## Pasang di shared hosting (Hostinger / cPanel)

1. Buat website baru (PHP 8.2+) dan database MySQL di panel hosting.
2. Hubungkan repo lewat menu **Git** sehingga kode masuk ke `public_html`. File `.htaccess` di folder utama mengarahkan semua permintaan ke folder `public/`.
3. Buat **Cron Job** yang menjalankan skrip pemasangan sekali (ganti nilainya):
   ```
   APP_URL=https://sis.contoh.sch.id DB_DATABASE=u123_sis DB_USERNAME=u123_sis ADMIN_EMAIL=admin@contoh.sch.id bash /home/u123/domains/sis.contoh.sch.id/public_html/deploy/hostinger.sh
   ```
4. Skrip membuat `.env` lalu berhenti. Buka **File Manager**, isi `DB_PASSWORD` dan `ADMIN_PASSWORD` di `.env`.
5. Jalankan cron itu sekali lagi: dependensi dipasang, tabel dibuat, dan akun admin dibuat. Log ada di `storage/logs/deploy.log`.
6. Setelah selesai, cron boleh dihapus. Jalankan lagi setiap kali ada pembaruan kode.

## Alur pemakaian

1. Admin mengisi **Tahun Ajaran** (tandai yang aktif), **Jurusan**, **Mata Pelajaran**, **Guru**, **Kelas** (pilih wali kelas), lalu **Siswa**.
2. Admin mengatur **Pembagian Mengajar** dan bobot nilai tiap mapel di tiap kelas.
3. Guru login, membuka **Input Absensi** setiap pertemuan dan **Input Nilai** setiap ada tugas / ulangan.
4. Wali kelas / admin membuka **Rekap Absensi**, **Leger Nilai**, dan mencetak **Rapor** dari menu Siswa.
5. Bila perlu, buat akun login siswa / orang tua dari form siswa (bagian "Akun login").

## Rumus nilai

```
nilai akhir = Σ (rata-rata komponen × bobot komponen) / Σ bobot komponen yang sudah ada nilainya
```

Predikat: A ≥ 90, B ≥ 80, C ≥ KKM, D < KKM.

## Pengembangan

```bash
php artisan test     # menjalankan tes otomatis (SQLite in-memory)
./vendor/bin/pint    # merapikan kode
```

Struktur penting:

- `app/Models` — model data
- `app/Services/PenilaianService.php` — hitung nilai akhir, leger, rapor
- `app/Services/RekapAbsensiService.php` — rekap absensi
- `app/Filament/Resources` — menu data master & input
- `app/Filament/Pages` — rekap absensi, leger, halaman siswa/ortu
- `resources/views/pdf` — tampilan rapor & leger PDF

## Integrasi CBT (Moodle / Panel Lentera)

Nilai ujian CBT bisa dikirim langsung ke SIS dari Moodle (Panel Lentera → **Sinkron SIS**).

1. Login admin SIS → **Pengaturan → Integrasi CBT** → **Buat token**. Salin token (hanya tampil sekali).
2. Di Panel Lentera → Sinkron SIS: isi alamat SIS dan tempel token → *Simpan & cek koneksi*.
3. Pilih jenis nilai (Ulangan Harian / UTS / UAS / …) dan kategori course, pasangkan tiap course ke mapel SIS, lalu **Kirim**.

Data siswa bisa dikirim dari Moodle (tombol *Kirim data siswa ke SIS*): username = NISN, nama depan = nama, nama belakang = kelas; tahun ajaran yang dipilih dijadikan aktif dan kelas dibuat otomatis. Mapel yang belum ada bisa dibuat langsung dari nama course, dan pembagian mengajar dibuat otomatis (guru diisi belakangan).

Siswa dicocokkan lewat NISN atau NIS = username Moodle. Nilai masuk ke penilaian kelas siswa sesuai pembagian mengajar (pengajaran) mapel tersebut. Kirim ulang memperbarui nilai, tidak membuat penilaian ganda.

API (Bearer token): `GET /api/cbt/ping`, `GET /api/cbt/referensi`, `POST /api/cbt/nilai`, `POST /api/cbt/siswa`.

## Rapor format sekolah

- **Akademik → Nilai Rapor** (guru): atur persen PG vs esai dan bobot kolom (Nilai Harian, UTS/UAS pengetahuan & keterampilan, total 100%), lalu isi nilai esai dan keterampilan. PG terisi otomatis dari CBT.
- Pengetahuan = PG × persen PG + esai × sisa persen. Tanpa nilai PG dianggap belum mengikuti.
- Keterangan otomatis: *Tuntas* atau *Remedial (belum mengikuti …; di bawah KKM: …)*; kolom remedial tercetak di Lembar Perbaikan.
- **Laporan → Ekstrakurikuler** (wali kelas/admin): ekskul, predikat, keterangan.
- **Pengaturan → Identitas Sekolah**: isi kop rapor (yayasan, akreditasi, program keahlian, alamat, kepala sekolah).
- Cetak: tombol *Rapor* di daftar Siswa, atau *Cetak rapor kelas* di Leger Nilai (satu PDF satu kelas).

## Deploy otomatis (Hostinger)

Hostinger menarik kode dari `main` secara otomatis (Git → Deploy otomatis). Langkah sesudahnya (migrasi & cache) dijalankan oleh cron tiap menit:

```
* * * * *  bash /home/u511186487/domains/sis.smkpag.sch.id/public_html/deploy/pasca-deploy.sh
```

Skrip hanya bekerja bila commit berubah, lalu menjalankan `optimize:clear`, `migrate --force`, `optimize`, `filament:optimize` (dan `composer install` bila `composer.lock` berubah). Log: `storage/logs/pasca-deploy.log`.
