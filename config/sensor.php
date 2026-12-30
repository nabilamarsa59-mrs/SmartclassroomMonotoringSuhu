<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Sensor Aktif (Menit)
    |--------------------------------------------------------------------------
    | Sensor dianggap aktif jika pembacaan terakhir masuk dalam rentang ini.
    */
    'online_timeout_minutes' => (int) env('SENSOR_ONLINE_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Ruangan Aktif untuk Mode Demo Lokal
    |--------------------------------------------------------------------------
    | Hanya berlaku saat APP_ENV=local dan SENSOR_DEMO_ACTIVE=true.
    | Saat perangkat sensor asli sudah terhubung, set SENSOR_DEMO_ACTIVE=false
    | di file .env agar status sepenuhnya mengikuti data masuk.
    */
    'demo_active_enabled' => (bool) env('SENSOR_DEMO_ACTIVE', true),
    'demo_active_rooms' => [
        'Ruang Kelas 1B',
        'Ruang Kelas 2A',
        'Lab Komputer',
    ],
];
