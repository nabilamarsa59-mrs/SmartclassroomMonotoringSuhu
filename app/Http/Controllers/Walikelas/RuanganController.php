<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RuanganController extends Controller
{
    public function index(): View
    {
        $rooms = Room::with('latestReading')
            ->where('is_active', true)
            ->orderBy('floor')->orderBy('name')
            ->get();

        $total   = $rooms->count();
        $warning = $rooms->where('status', 'warning')->count();
        $normal  = $total - $warning;

        return view('WaliKelas.Ruangan', compact('rooms', 'total', 'normal', 'warning'));
    }

    public function show(Room $room): View
    {
        abort_unless($room->is_active, 404);

        $latest = $room->latestReading;
        $isOnline = $room->is_online;

        $tempMax = (float) $room->temp_max;
        $tempMaxLabel = $this->formatLimit($tempMax);

        $isTempWarning = $latest && (float) $latest->temperature > $tempMax;
        $isHumWarning = $latest && (int) $latest->humidity > (int) $room->humidity_max;

        $tempStatus = $latest ? ($isTempWarning ? 'Peringatan' : 'Normal') : '—';
        $humStatus = $latest ? ($isHumWarning ? 'Peringatan' : 'Normal') : '—';

        // Data grafik batang: prioritaskan pembacaan hari ini; jika kosong ambil pembacaan terbaru
        $todayReadings = $room->readings()
            ->whereDate('recorded_at', today())
            ->orderBy('recorded_at')
            ->get();

        $chartTitle = 'Suhu hari ini';
        $sourceReadings = $todayReadings;

        if ($sourceReadings->isEmpty()) {
            $sourceReadings = $room->readings()
                ->latest('recorded_at')
                ->limit(7)
                ->get()
                ->sortBy('recorded_at')
                ->values();
            $chartTitle = 'Suhu terbaru';
        } elseif ($sourceReadings->count() > 8) {
            $sourceReadings = $sourceReadings->slice(-8)->values();
        }

        $averageTemperature = $sourceReadings->isNotEmpty()
            ? (float) $sourceReadings->avg('temperature')
            : null;
        $averageHumidity = $sourceReadings->isNotEmpty()
            ? (float) $sourceReadings->avg('humidity')
            : null;

        // Skala sumbu-Y selaras antara batang grafik dan garis batas suhu normal (temp_max)
        $temps = $sourceReadings->pluck('temperature')->map(fn ($v) => (float) $v);
        $minTemp = $temps->isNotEmpty() ? $temps->min() : $tempMax - 4;
        $maxTemp = $temps->isNotEmpty() ? $temps->max() : $tempMax;

        $chartMin = floor(min($minTemp, $tempMax) - 2);
        $chartMax = ceil(max($maxTemp, $tempMax) + 1);
        $chartRange = max($chartMax - $chartMin, 1.0);
        $thresholdPercent = (int) round((($tempMax - $chartMin) / $chartRange) * 100);
        $lastIndex = $sourceReadings->count() - 1;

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

        // Riwayat peringatan hari ini
        $warnings = $room->readings()
            ->whereDate('recorded_at', today())
            ->where(function ($q) use ($room) {
                $q->where('temperature', '>', $room->temp_max)
                  ->orWhere('humidity', '>', $room->humidity_max);
            })
            ->latest('recorded_at')
            ->limit(5)
            ->get();

        // Info sensor
        $sensorId = 'SNR-' . Str::upper(substr($room->device_token, 0, 8));
        $lastActiveLabel = match (true) {
            ! $latest => 'Belum ada',
            $isOnline && $latest->recorded_at->gt(now()->subMinute()) => 'Baru saja',
            $latest->recorded_at->isToday() => $latest->recorded_at->format('H.i'),
            default => $latest->recorded_at->locale('id')->translatedFormat('d M, H.i'),
        };
        $lastTimeOnly = $latest ? $latest->recorded_at->format('H.i') : null;

        // Analisis AI dari data grafik
        $analysis = $this->buildAnalysis($sourceReadings, $tempMax, $tempMaxLabel, $isTempWarning, $latest);

        return view('WaliKelas.RuanganDetail', compact(
            'room',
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
     * Susun ringkasan analisis suhu berbasis data pembacaan ruangan.
     *
     * @return array<string, string|null>
     */
    private function buildAnalysis($readings, float $tempMax, string $tempMaxLabel, bool $isTempWarning, $latest): array
    {
        if ($readings->isEmpty()) {
            return [
                'headline' => 'Belum ada data suhu untuk dianalisis pada ruangan ini.',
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
                ? "Suhu terbaru tercatat " . number_format($lastTemp, 1, ',', '.') . "°C dan melewati batas {$tempMaxLabel}°C. Periksa ventilasi atau AC."
                : "Suhu tercatat " . number_format($lastTemp, 1, ',', '.') . "°C dan berada dalam kondisi normal.";
        } elseif ($peakExceeded) {
            $headline = $isTempWarning
                ? "Suhu saat ini melewati batas {$tempMaxLabel}°C. Buka jendela atau periksa AC."
                : "Suhu sempat melewati batas {$tempMaxLabel}°C pada pukul {$peak->recorded_at->format('H.i')} lalu turun kembali.";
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