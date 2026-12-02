<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PelangganSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // Password default untuk seluruh akun pelanggan demo: password123
        $passwordHash = password_hash('password123', PASSWORD_BCRYPT);
        // Ubah prefix $2y$ menjadi $2a$ agar 100% kompatibel dengan parser bcrypt Go Gin
        $passwordHash = str_replace('$2y$', '$2a$', $passwordHash);

        $pelangganList = [
            [
                'nama_lengkap'  => 'Rahmat Hidayat',
                'username'      => 'rahmathidayat',
                'email'         => 'rahmathidayat@gmail.com',
                'password'      => $passwordHash,
                'jenis_pengguna'=> 'Pelanggan',
                'jenis_kelamin' => 'Laki-laki',
                'no_telepon'    => '081267891234',
                'alamat'        => 'Jl. Sudirman No. 45, Tarok Dipo, Kec. Guguk Panjang, Kota Bukittinggi, Sumatera Barat',
            ],
            [
                'nama_lengkap'  => 'Siti Nurhaliza',
                'username'      => 'sitinurhaliza',
                'email'         => 'siti.nurhaliza@gmail.com',
                'password'      => $passwordHash,
                'jenis_pengguna'=> 'Pelanggan',
                'jenis_kelamin' => 'Perempuan',
                'no_telepon'    => '082173456789',
                'alamat'        => 'Jl. Khatib Sulaiman No. 12, Lolong Belanti, Kec. Padang Utara, Kota Padang, Sumatera Barat',
            ],
            [
                'nama_lengkap'  => 'Budi Santoso',
                'username'      => 'budisantoso',
                'email'         => 'budisantoso@gmail.com',
                'password'      => $passwordHash,
                'jenis_pengguna'=> 'Pelanggan',
                'jenis_kelamin' => 'Laki-laki',
                'no_telepon'    => '085263124578',
                'alamat'        => 'Komplek Griya Kubu Indah Blok C No. 8, Kubu Gulai Bancah, Kec. Mandiangin Koto Selayan, Kota Bukittinggi, Sumatera Barat',
            ],
            [
                'nama_lengkap'  => 'Dewi Anggraini',
                'username'      => 'dewianggraini',
                'email'         => 'dewi.anggraini@gmail.com',
                'password'      => $passwordHash,
                'jenis_pengguna'=> 'Pelanggan',
                'jenis_kelamin' => 'Perempuan',
                'no_telepon'    => '081398765432',
                'alamat'        => 'Jl. Raya Padang - Bukittinggi Km 18, Kec. Batang Anai, Kab. Padang Pariaman, Sumatera Barat',
            ],
            [
                'nama_lengkap'  => 'Fajri Ramadhan',
                'username'      => 'fajriramadhano',
                'email'         => 'fajri.ramadhan@gmail.com',
                'password'      => $passwordHash,
                'jenis_pengguna'=> 'Pelanggan',
                'jenis_kelamin' => 'Laki-laki',
                'no_telepon'    => '082384759102',
                'alamat'        => 'Jorong Lambah, Nagari Lambah, Kec. Ampek Angkek, Kab. Agam, Sumatera Barat',
            ],
        ];

        foreach ($pelangganList as $p) {
            $existing = DB::table('users')
                ->where('username', $p['username'])
                ->orWhere('email', $p['email'])
                ->first();

            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update([
                    'nama_lengkap'  => $p['nama_lengkap'],
                    'username'      => $p['username'],
                    'email'         => $p['email'],
                    'password'      => $p['password'],
                    'jenis_pengguna'=> $p['jenis_pengguna'],
                    'jenis_kelamin' => $p['jenis_kelamin'],
                    'no_telepon'    => $p['no_telepon'],
                    'alamat'        => $p['alamat'],
                    'updated_at'    => $now,
                ]);
            } else {
                DB::table('users')->insert([
                    'nama_lengkap'  => $p['nama_lengkap'],
                    'username'      => $p['username'],
                    'email'         => $p['email'],
                    'password'      => $p['password'],
                    'jenis_pengguna'=> $p['jenis_pengguna'],
                    'jenis_kelamin' => $p['jenis_kelamin'],
                    'no_telepon'    => $p['no_telepon'],
                    'alamat'        => $p['alamat'],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}
