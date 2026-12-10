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
            ['Ruang Kelas 1A', 1, 25.8, 62],
            ['Ruang Kelas 1B', 1, 27.2, 58],
            ['Ruang Kelas 2A', 2, 29.4, 65],
            ['Ruang Kelas 2B', 2, 24.1, 60],
            ['Ruang Kelas 3A', 3, 26.0, 61],
            ['Lab Komputer',   2, 28.8, 70],
        ];

        foreach ($rooms as [$name, $floor, $temp, $hum]) {
            $room = Room::firstOrCreate(
                ['name' => $name],
                [
                    'floor' => $floor,
                    'device_token' => Str::random(40),
                ],
            );

            if (! $room->readings()->exists()) {
                $room->readings()->create([
                    'temperature' => $temp,
                    'humidity' => $hum,
                    'recorded_at' => now(),
                ]);
            }
        }
    }
}
