<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Membuat akun admin awal. Jalankan `php artisan db:seed --class=DemoSeeder`
     * bila ingin mengisi data contoh (kelas, siswa, nilai, absensi).
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@sekolah.test')],
            [
                'name' => 'Administrator',
                'password' => env('ADMIN_PASSWORD', 'password'),
                'role' => Role::Admin,
                'aktif' => true,
            ],
        );
    }
}
