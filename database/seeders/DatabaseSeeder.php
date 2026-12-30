<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PetugasTUSeeder::class);

        User::updateOrCreate(
            ['email' => 'nabila@sekolah.test'],
            [
                'name' => 'Bu Nabila',
                'nip' => '1234567890',
                'password' => Hash::make('password'),
                'role' => 'guru',
                'status' => 'Aktif',
            ],
        );

        $rooms = [
            // Offline (sesuai contoh: data berhenti > 10 menit yang lalu)
            [
                'name' => 'Ruang Kelas 1A',
                'floor' => 1,
                'readings' => [
                    [480, 24.1, 60],
                    [420, 24.6, 60],
                    [360, 25.0, 61],
                    [300, 25.4, 61],
                    [240, 26.1, 63],
                    [180, 26.3, 63],
                    [120, 25.8, 62],
                ],
            ],
            // Aktif - Normal
            [
                'name' => 'Ruang Kelas 1B',
                'floor' => 1,
                'readings' => [
                    [360, 25.2, 56],
                    [300, 25.8, 57],
                    [240, 26.3, 57],
                    [180, 26.9, 58],
                    [120, 27.2, 59],
                    [60,  27.0, 58],
                    [0,   26.8, 58],
                ],
            ],
            // Aktif - Peringatan (suhu melewati batas 28°C)
            [
                'name' => 'Ruang Kelas 2A',
                'floor' => 2,
                'readings' => [
                    [360, 26.4, 61],
                    [300, 27.1, 62],
                    [240, 27.8, 63],
                    [180, 28.4, 64],
                    [120, 29.0, 65],
                    [60,  29.6, 66],
                    [0,   29.4, 65],
                ],
            ],
            // Tidak aktif - Normal
            [
                'name' => 'Ruang Kelas 2B',
                'floor' => 2,
                'readings' => [
                    [420, 23.5, 58],
                    [360, 23.8, 59],
                    [300, 24.0, 59],
                    [240, 24.3, 60],
                    [180, 24.5, 61],
                    [120, 24.2, 60],
                    [75,  24.1, 60],
                ],
            ],
            // Tidak aktif - Normal
            [
                'name' => 'Ruang Kelas 3A',
                'floor' => 3,
                'readings' => [
                    [360, 24.8, 59],
                    [300, 25.2, 60],
                    [240, 25.7, 60],
                    [180, 26.2, 62],
                    [90,  26.0, 61],
                ],
            ],
            // Aktif - Peringatan (suhu tinggi + kelembapan 70%)
            [
                'name' => 'Lab Komputer',
                'floor' => 2,
                'readings' => [
                    [360, 26.0, 64],
                    [300, 26.8, 66],
                    [240, 27.4, 67],
                    [180, 28.1, 68],
                    [120, 28.5, 69],
                    [60,  29.0, 71],
                    [0,   28.8, 70],
                ],
            ],
        ];

        $now = now();

        foreach ($rooms as $data) {
            $room = Room::firstOrCreate(
                ['name' => $data['name']],
                [
                    'floor' => $data['floor'],
                    'device_token' => Str::random(40),
                ],
            );

            // Jika belum ada data atau baru 1 data awal, isi seri data contoh agar grafik & status online/offline terlihat
            if ($room->readings()->count() <= 1) {
                $room->readings()->delete();

                foreach ($data['readings'] as [$minutesAgo, $temp, $hum]) {
                    $room->readings()->create([
                        'temperature' => $temp,
                        'humidity' => $hum,
                        'recorded_at' => $now->copy()->subMinutes($minutesAgo),
                    ]);
                }
            }
        }
    }
}
