<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        $rooms = Room::with('latestReading')
            ->where('is_active', true)
            ->orderBy('floor')
            ->orderBy('name')
            ->get();

        // Pastikan tetap ada ruangan dipilih bila tabel rooms kosong
        if ($rooms->isEmpty()) {
            return view('WaliKelas.Riwayat', [
                'rooms' => $rooms,
                'selectedRoom' => null,
            ]);
        }

        $requestedRoomId = (int) $request->query('room_id', 0);
        $selectedRoom = $rooms->firstWhere('id', $requestedRoomId) ?? $rooms->first();

        // Parse & batasi tanggal hanya hari ini atau ke belakang
        $today = today();
        $rawDate = (string) $request->query('tanggal', $today->format('Y-m-d'));
        try {
            $selectedDate = Carbon::createFromFormat('Y-m-d', $rawDate)->startOfDay();
        } catch (\Throwable $e) {
            $selectedDate = $today->copy();
        }

        if ($selectedDate->gt($today)) {
            $selectedDate = $today->copy();
        }

        $isToday = $selectedDate->isSameDay($today);
        $selectedDateStr = $selectedDate->format('Y-m-d');
        $todayStr = $today->format('Y-m-d');
        $prevDateStr = $selectedDate->copy()->subDay()->format('Y-m-d');
        $nextDateStr = $isToday ? null : $selectedDate->copy()->addDay()->format('Y-m-d');

        $shortDateLabel = match (true) {
            $isToday => 'Hari ini',
            $selectedDate->isYesterday() => 'Kemarin',
            default => $selectedDate->locale('id')->translatedFormat('d M Y'),
        };
        $fullDateLabel = $selectedDate->locale('id')->translatedFormat('l, d F Y');

        // Ambil data asli dari DB bila ada; jika tanggal lampau belum punya data, buat data dummy deterministik yang berbeda-beda
        $dbReadings = $selectedRoom->readings()
            ->whereDate('recorded_at', $selectedDate)
            ->orderBy('recorded_at')
            ->get();

        $isDummyData = false;
        if ($dbReadings->isNotEmpty()) {
            $sourceReadings = $dbReadings->count() > 8
                ? $dbReadings->slice(-8)->values()
                : $dbReadings->values();
        } else {
            $sourceReadings = $this->generateDummyReadings($selectedRoom, $selectedDate);
            $isDummyData = true;
        }

        $latest = $sourceReadings->last();
        $isOnline = $isToday && ! $isDummyData && $selectedRoom->is_online;

        $tempMax = (float) $selectedRoom->temp_max;
        $tempMaxLabel = $this->formatLimit($tempMax);

        $isTempWarning = $latest && (float) $latest->temperature > $tempMax;
        $isHumWarning = $latest && (int) $latest->humidity > (int) $selectedRoom->humidity_max;

        $tempStatus = $latest ? ($isTempWarning ? 'Peringatan' : 'Normal') : '—';
        $humStatus = $latest ? ($isHumWarning ? 'Peringatan' : 'Normal') : '—';

        $chartTitle = $isToday ? 'Suhu hari ini' : 'Suhu ' . $selectedDate->locale('id')->translatedFormat('d F Y');

        // Skala sumbu-Y selaras antara batang grafik dan garis batas suhu normal
        $temps = $sourceReadings->pluck('temperature')->map(fn ($v) => (float) $v);
        $minTemp = $temps->isNotEmpty() ? $temps->min() : $tempMax - 4;
        $maxTemp = $temps->isNotEmpty() ? $temps->max() : $tempMax;

        $chartMin = floor(min($minTemp, $tempMax) - 2);
        $chartMax = ceil(max($maxTemp, $tempMax) + 1);
        $chartRange = max($chartMax - $chartMin, 1.0);
        $thresholdPercent = (int) round((($tempMax - $chartMin) / $chartRange) * 100);
        $lastIndex = $sourceReadings->count() - 1;

        $averageTemperature = $sourceReadings->isNotEmpty()
            ? (float) $sourceReadings->avg('temperature')
            : null;
        $averageHumidity = $sourceReadings->isNotEmpty()
            ? (float) $sourceReadings->avg('humidity')
            : null;

        $bars = $sourceReadings->values()->map(function ($reading, $index) use ($chartMin, $chartRange, $tempMax, $lastIndex, $isOnline) {
            $temp = (float) $reading->temperature;
            $height = (int) max(16, min(100, round((($temp - $chartMin) / $chartRange) * 100)));

            return [
                'temp' => $temp,
                'temp_label' => number_format($temp, 1, ',', '.') . '°',
                'time_label' => $reading->recorded_at->format('H.i'),
                'height' => $height,
                'is_warning' => $temp > $tempMax,
                'is_live' => $isOnline && $index === $lastIndex,
            ];
        });

        // Riwayat peringatan pada tanggal terpilih
        $warnings = $sourceReadings
            ->filter(fn ($r) => (float) $r->temperature > $tempMax || (int) $r->humidity > (int) $selectedRoom->humidity_max)
            ->sortByDesc('recorded_at')
            ->take(5)
            ->values();

        // Info sensor
        $sensorId = 'SNR-' . Str::upper(substr($selectedRoom->device_token, 0, 8));
        $lastActiveLabel = match (true) {
            ! $latest => 'Belum ada',
            ! $isToday => $selectedDate->locale('id')->translatedFormat('d M, ') . $latest->recorded_at->format('H.i'),
            $isOnline && $latest->recorded_at->gt(now()->subMinute()) => 'Baru saja',
            default => $latest->recorded_at->format('H.i'),
        };
        $lastTimeOnly = $latest ? $latest->recorded_at->format('H.i') : null;

        // Analisis AI dari data tanggal terpilih
        $analysis = $this->buildAnalysis($sourceReadings, $tempMax, $tempMaxLabel, $isTempWarning, $latest, $isToday);

        return view('WaliKelas.Riwayat', compact(
            'rooms',
            'selectedRoom',
            'selectedDateStr',
            'todayStr',
            'prevDateStr',
            'nextDateStr',
            'shortDateLabel',
            'fullDateLabel',
            'isToday',
            'isDummyData',
            'latest',
            'isOnline',
            'tempMaxLabel',
            'isTempWarning',
            'isHumWarning',
            'tempStatus',
            'humStatus',
            'chartTitle',
            'bars',
            'thresholdPercent',
            'averageTemperature',
            'averageHumidity',
            'warnings',
            'sensorId',
            'lastActiveLabel',
            'lastTimeOnly',
            'analysis',
        ));
    }

    /**
     * Buat data dummy per jam yang deterministik & berbeda-beda tiap ruangan dan tanggal.
     *
     * @return Collection<int, object>
     */
    private function generateDummyReadings(Room $room, Carbon $date): Collection
    {
        $seed = abs(crc32($room->id . '|' . $room->name . '|' . $date->format('Y-m-d')));
        mt_srand($seed);

        // Profil dasar tiap jenis ruangan agar suhu & kelembapan terasa nyata dan berbeda
        $lowerName = Str::lower($room->name);
        [$baseTemp, $baseHum] = match (true) {
            str_contains($lowerName, 'lab') => [26.2, 65],
            str_contains($lowerName, '2a') => [26.4, 61],
            str_contains($lowerName, '2b') => [23.4, 57],
            str_contains($lowerName, '1b') => [25.0, 56],
            str_contains($lowerName, '3a') => [24.6, 59],
            default => [24.0, 58],
        };

        // Variasi cuaca harian yang unik per tanggal + ruangan
        $dayTempShift = (mt_rand(-16, 22)) / 10; // -1.6 .. +2.2 °C
        $dayHumShift = mt_rand(-6, 10);
        $peakHourIndex = mt_rand(3, 5); // puncak di jam 11.00 - 13.00
        $amplitude = (mt_rand(15, 36)) / 10; // kenaikan siang hari 1.5 .. 3.6 °C

        $hours = [8, 9, 10, 11, 12, 13, 14];
        $points = collect();

        foreach ($hours as $idx => $hour) {
            // Kurva naik menuju jam puncak lalu sedikit turun
            $distance = abs($idx - $peakHourIndex);
            $curve = max(0.0, 1 - ($distance / 4.2));
            $jitter = (mt_rand(-4, 4)) / 10;

            $temp = round(max(21.5, min(32.5, $baseTemp + $dayTempShift + ($amplitude * $curve) + $jitter)), 1);
            $hum = (int) max(45, min(84, $baseHum + $dayHumShift + round($curve * 5) + mt_rand(-2, 2)));

            $points->push((object) [
                'temperature' => $temp,
                'humidity' => $hum,
                'recorded_at' => $date->copy()->setTime($hour, 0),
            ]);
        }

        // Kembalikan seed acak PHP agar tidak memengaruhi kode lain
        mt_srand();

        return $points;
    }

    /**
     * @return array<string, string>
     */
    private function buildAnalysis(Collection $readings, float $tempMax, string $tempMaxLabel, bool $isTempWarning, $latest, bool $isToday): array
    {
        if ($readings->isEmpty()) {
            return [
                'headline' => 'Belum ada data suhu untuk dianalisis pada tanggal ini.',
                'delta_title' => 'Perubahan suhu',
                'delta_value' => '—',
                'delta_sub' => 'Belum ada pembacaan',
                'peak_value' => '—',
                'peak_sub' => 'Belum ada pembacaan',
                'gap_title' => "Jarak puncak ke batas {$tempMaxLabel}°C",
                'gap_value' => '—',
                'gap_sub' => 'Belum melewati batas',
            ];
        }

        $first = $readings->first();
        $last = $readings->last();
        $peak = $readings->sortByDesc(fn ($r) => (float) $r->temperature)->first();

        $firstTemp = (float) $first->temperature;
        $lastTemp = (float) $last->temperature;
        $peakTemp = (float) $peak->temperature;

        $delta = $lastTemp - $firstTemp;
        $deltaSign = $delta > 0 ? '+' : ($delta < 0 ? '-' : '');
        $deltaAbs = number_format(abs($delta), 1, ',', '.');

        $peakExceeded = $peakTemp > $tempMax;
        $gap = $tempMax - $peakTemp;
        $gapValue = $peakExceeded
            ? '+' . number_format(abs($gap), 1, ',', '.') . '°C'
            : number_format(abs($gap), 1, ',', '.') . '°C';

        $rangeText = $readings->count() > 1
            ? $first->recorded_at->format('H.i') . '–' . $last->recorded_at->format('H.i')
            : null;

        if ($readings->count() === 1) {
            $headline = $isTempWarning
                ? 'Suhu tercatat ' . number_format($lastTemp, 1, ',', '.') . "°C dan melewati batas {$tempMaxLabel}°C."
                : 'Suhu tercatat ' . number_format($lastTemp, 1, ',', '.') . '°C dan berada dalam kondisi normal.';
        } elseif ($peakExceeded) {
            if ($isToday && $isTempWarning) {
                $headline = "Suhu saat ini melewati batas {$tempMaxLabel}°C. Buka jendela atau periksa AC.";
            } else {
                $headline = "Suhu sempat melewati batas {$tempMaxLabel}°C pada pukul {$peak->recorded_at->format('H.i')} dengan puncak " . number_format($peakTemp, 1, ',', '.') . '°C.';
            }
        } elseif ($peakTemp > $lastTemp && $peak->recorded_at->lt($last->recorded_at)) {
            $headline = "Suhu tetap normal dan sempat turun setelah pukul {$peak->recorded_at->format('H.i')}.";
        } elseif ($delta >= 0.5) {
            $headline = "Suhu cenderung naik dari pukul {$first->recorded_at->format('H.i')} hingga {$last->recorded_at->format('H.i')}, masih dalam batas aman.";
        } elseif ($delta <= -0.5) {
            $headline = "Suhu cenderung menurun dari pukul {$first->recorded_at->format('H.i')} hingga {$last->recorded_at->format('H.i')} dalam kondisi normal.";
        } else {
            $headline = 'Suhu terpantau stabil dan berada dalam batas aman.';
        }

        $deltaTitle = match (true) {
            $rangeText === null => 'Perubahan suhu',
            $delta > 0 => "Kenaikan {$rangeText}",
            $delta < 0 => "Penurunan {$rangeText}",
            default => "Perubahan {$rangeText}",
        };

        $deltaSub = $readings->count() > 1
            ? 'Dari ' . number_format($firstTemp, 1, ',', '.') . '°C ke ' . number_format($lastTemp, 1, ',', '.') . '°C'
            : 'Satu pembacaan pada pukul ' . $last->recorded_at->format('H.i');

        return [
            'headline' => $headline,
            'delta_title' => $deltaTitle,
            'delta_value' => "{$deltaSign}{$deltaAbs}°C",
            'delta_sub' => $deltaSub,
            'peak_value' => number_format($peakTemp, 1, ',', '.') . '°C',
            'peak_sub' => 'Pukul ' . $peak->recorded_at->format('H.i'),
            'gap_title' => "Jarak puncak ke batas {$tempMaxLabel}°C",
            'gap_value' => $gapValue,
            'gap_sub' => $peakExceeded ? 'Melewati batas normal' : 'Belum melewati batas',
        ];
    }

    private function formatLimit(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
