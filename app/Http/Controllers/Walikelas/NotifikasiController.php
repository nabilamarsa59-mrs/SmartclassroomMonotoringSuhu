<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\SensorReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public const READ_SESSION_KEY = 'walikelas_read_notifications';
    private const ORIGIN_SESSION_KEY = 'walikelas_notif_origin';

    /**
     * Hitung jumlah notifikasi belum dibaca untuk sesi pengguna saat ini.
     */
    public static function unreadCount(Request $request): int
    {
        $readIds = $request->session()->get(self::READ_SESSION_KEY, []);

        return (new self())->buildNotifications($readIds)
            ->where('is_read', false)
            ->count();
    }

    /** @var array<string, string> */
    private const ALLOWED_ORIGINS = [
        'dashboard' => 'walikelas.dashboard',
        'ruangan' => 'walikelas.ruangan',
        'riwayat' => 'walikelas.riwayat',
        'pengaturan' => 'walikelas.pengaturan',
    ];

    public function index(Request $request): View
    {
        $readIds = $request->session()->get(self::READ_SESSION_KEY, []);
        $notifications = $this->buildNotifications($readIds);

        $unreadCount = $notifications->where('is_read', false)->count();
        $groups = $notifications->groupBy('group');

        $activeMenu = $this->resolveOrigin($request);
        $backUrl = route(self::ALLOWED_ORIGINS[$activeMenu]);

        return view('WaliKelas.Notifikasi', compact('groups', 'unreadCount', 'backUrl', 'activeMenu'));
    }

    private function resolveOrigin(Request $request): string
    {
        $fromQuery = (string) $request->query('dari', '');
        if (array_key_exists($fromQuery, self::ALLOWED_ORIGINS)) {
            $request->session()->put(self::ORIGIN_SESSION_KEY, $fromQuery);

            return $fromQuery;
        }

        $previousPath = parse_url(url()->previous(), PHP_URL_PATH) ?? '';
        foreach (array_keys(self::ALLOWED_ORIGINS) as $key) {
            if (str_ends_with($previousPath, "/walikelas/{$key}")) {
                $request->session()->put(self::ORIGIN_SESSION_KEY, $key);

                return $key;
            }
        }

        $saved = (string) $request->session()->get(self::ORIGIN_SESSION_KEY, 'dashboard');

        return array_key_exists($saved, self::ALLOWED_ORIGINS) ? $saved : 'dashboard';
    }

    public function markRead(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:120'],
        ]);

        $readIds = $request->session()->get(self::READ_SESSION_KEY, []);
        if (! in_array($validated['id'], $readIds, true)) {
            $readIds[] = $validated['id'];
            $request->session()->put(self::READ_SESSION_KEY, $readIds);
        }

        if ($request->expectsJson()) {
            $unreadCount = $this->buildNotifications($readIds)->where('is_read', false)->count();

            return response()->json([
                'ok' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return redirect()->route('walikelas.notifikasi');
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $readIds = $request->session()->get(self::READ_SESSION_KEY, []);
        $allIds = $this->buildNotifications($readIds)->pluck('id')->all();

        $merged = array_values(array_unique(array_merge($readIds, $allIds)));
        $request->session()->put(self::READ_SESSION_KEY, $merged);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return redirect()->route('walikelas.notifikasi');
    }

    /**
     * Susun daftar notifikasi dari pembacaan sensor ruangan yang aktif.
     *
     * @param  array<int, string>  $readIds
     * @return Collection<int, array<string, mixed>>
     */
    private function buildNotifications(array $readIds): Collection
    {
        $rooms = Room::with([
                'latestReading',
                'readings' => fn ($q) => $q->latest('recorded_at')->limit(5),
            ])
            ->where('is_active', true)
            ->orderBy('floor')
            ->orderBy('name')
            ->get();

        $items = collect();

        foreach ($rooms as $room) {
            /** @var Collection<int, SensorReading> $readings */
            $readings = $room->readings;
            $latest = $readings->first();

            // 1. Peringatan kondisi terbaru (suhu / kelembapan di atas batas)
            if ($latest && $this->isWarning($room, $latest)) {
                $id = "warn-{$room->id}-{$latest->id}";
                $temp = $this->formatTemp((float) $latest->temperature);
                $tempMax = $this->formatLimit((float) $room->temp_max);
                $tempHigh = (float) $latest->temperature > (float) $room->temp_max;

                if ($tempHigh && (int) $latest->humidity >= 68) {
                    $title = "Suhu tinggi di {$room->name}";
                    $message = "{$temp}°C dengan kelembapan {$latest->humidity}%. Periksa AC.";
                } elseif ($tempHigh) {
                    $title = "Suhu tinggi di {$room->name}";
                    $message = "{$temp}°C, melewati batas {$tempMax}°C. Buka jendela atau nyalakan kipas.";
                } else {
                    $title = "Kelembapan tinggi di {$room->name}";
                    $message = "Kelembapan {$latest->humidity}%, melewati batas {$room->humidity_max}%. Periksa ventilasi atau AC.";
                }

                $items->push([
                    'id' => $id,
                    'category' => 'peringatan',
                    'type' => 'warning',
                    'title' => $title,
                    'message' => $message,
                    'occurred_at' => $latest->recorded_at,
                    'time_label' => $latest->recorded_at->format('H.i'),
                    'group' => $this->groupLabel($latest->recorded_at),
                    'is_read' => in_array($id, $readIds, true),
                ]);
            }

            // 2. Status sensor offline (tidak ada data atau > 10 menit tidak mengirim)
            if (! $latest) {
                $timestamp = $room->updated_at ?? now();
                $id = "offline-{$room->id}-none";

                $items->push([
                    'id' => $id,
                    'category' => 'sensor',
                    'type' => 'offline',
                    'title' => "Sensor tidak aktif: {$room->name}",
                    'message' => 'Belum ada data masuk dari sensor. Cek daya dan Wi-Fi.',
                    'occurred_at' => $timestamp,
                    'time_label' => $timestamp->format('H.i'),
                    'group' => $this->groupLabel($timestamp),
                    'is_read' => in_array($id, $readIds, true),
                ]);
            } elseif (! $room->is_online) {
                $id = "offline-{$room->id}-{$latest->id}";

                $items->push([
                    'id' => $id,
                    'category' => 'sensor',
                    'type' => 'offline',
                    'title' => "Sensor tidak aktif: {$room->name}",
                    'message' => "Data terakhir pukul {$latest->recorded_at->format('H.i')}. Cek daya dan Wi-Fi.",
                    'occurred_at' => $latest->recorded_at,
                    'time_label' => $latest->recorded_at->format('H.i'),
                    'group' => $this->groupLabel($latest->recorded_at),
                    'is_read' => in_array($id, $readIds, true),
                ]);
            }

            // 3. Pemulihan kondisi (kembali normal dari pembacaan peringatan sebelumnya)
            for ($i = 0; $i < $readings->count() - 1; $i++) {
                $newer = $readings[$i];
                $older = $readings[$i + 1];

                if (! $this->isWarning($room, $newer) && $this->isWarning($room, $older)) {
                    $id = "normal-{$room->id}-{$newer->id}";
                    $temp = $this->formatTemp((float) $newer->temperature);

                    $items->push([
                        'id' => $id,
                        'category' => 'peringatan',
                        'type' => 'normal',
                        'title' => "{$room->name} kembali normal",
                        'message' => "Suhu turun menjadi {$temp}°C.",
                        'occurred_at' => $newer->recorded_at,
                        'time_label' => $newer->recorded_at->format('H.i'),
                        'group' => $this->groupLabel($newer->recorded_at),
                        'is_read' => in_array($id, $readIds, true),
                    ]);
                    break;
                }
            }
        }

        return $items->sortByDesc('occurred_at')->values();
    }

    private function isWarning(Room $room, SensorReading $reading): bool
    {
        return (float) $reading->temperature > (float) $room->temp_max
            || (int) $reading->humidity > (int) $room->humidity_max;
    }

    private function formatTemp(float $value): string
    {
        return number_format($value, 1, ',', '.');
    }

    private function formatLimit(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }

    private function groupLabel($date): string
    {
        if ($date->isToday()) {
            return 'Hari ini';
        }

        if ($date->isYesterday()) {
            return 'Kemarin';
        }

        return $date->locale('id')->translatedFormat('d F Y');
    }
}
