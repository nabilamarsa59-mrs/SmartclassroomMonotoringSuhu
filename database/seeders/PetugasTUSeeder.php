<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PetugasTUSeeder extends Seeder
{
    /**
     * Membuat (atau mengatur ulang) akun Petugas TU.
     * Jalankan: php artisan db:seed --class=PetugasTUSeeder
     */
    public function run(): void
    {
        $tu = User::updateOrCreate(
            ['email' => 'tu@smartclassroom.sch.id'],
            [
                'name' => 'Sarah Amalia',
                'role' => 'tu',
                'status' => 'Aktif',
                'password' => Hash::make('tu12345'),
            ],
        );

        $this->command->info('Akun Petugas TU siap dipakai.');
        $this->command->info('Email         : '.$tu->email);
        $this->command->info('Kata sandi    : tu12345');
    }
}
