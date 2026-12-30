<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartClassroom - Riwayat {{ $selectedRoom?->name ?? 'Ruangan' }}</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        sage: {
                            50: '#f4f7f4',
                            100: '#e3ebe3',
                            200: '#c8d8c8',
                            300: '#a3be9f',
                            500: '#52796f',
                            600: '#3a5a40',
                            700: '#2f4836',
                            800: '#23382b',
                            900: '#19281f',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Inter Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#f8faf8] text-slate-800 antialiased min-h-screen flex">

    @include('WaliKelas.partials.sidebar', ['activeMenu' => 'riwayat'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0">

        <!-- TOP HEADER NAVBAR -->
        <header class="h-20 bg-white border-b border-sage-100 px-6 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleMobileMenu()" class="md:hidden text-slate-600 hover:text-slate-900 shrink-0" aria-label="Buka menu">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
                <div class="min-w-0">
                    <h2 class="text-xl font-bold text-slate-800 leading-tight truncate">
                        {{ $selectedRoom ? $selectedRoom->name : 'Riwayat' }}
                    </h2>
                    <p class="text-xs text-slate-500 truncate">
                        @if ($selectedRoom)
                            Lantai {{ $selectedRoom->floor }} • {{ $fullDateLabel }}
                        @else
                            Data riwayat suhu dan kelembapan ruangan
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                @if ($selectedRoom)
                    @if (! $isToday)
                        <span class="hidden sm:inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-200/80 text-slate-700 text-xs font-semibold">
                            <span class="w-2 h-2 rounded-full bg-slate-600"></span>
                            <span>Arsip • {{ $shortDateLabel }}</span>
                        </span>
                    @elseif ($isOnline)
                        <span class="hidden sm:inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-sage-100 text-sage-800 text-xs font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span>Sensor aktif</span>
                        </span>
                    @else
                        <span class="hidden sm:inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-200/80 text-slate-700 text-xs font-semibold">
                            <span class="w-2 h-2 rounded-full bg-slate-700"></span>
                            <span>Sensor tidak aktif</span>
                        </span>
                    @endif
                @endif

                @include('WaliKelas.partials.notification-bell', ['dari' => 'riwayat'])
            </div>
        </header>

        <!-- MOBILE DRAWER -->
        <div id="mobileMenu" class="md:hidden hidden bg-white border-b border-sage-100 px-4 py-3 space-y-1">
            <a href="{{ route('walikelas.dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-sage-50 rounded-lg">
                <i data-lucide="home" class="w-4 h-4"></i><span>Beranda</span>
            </a>
            <a href="{{ route('walikelas.ruangan') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-sage-50 rounded-lg">
                <i data-lucide="layout-grid" class="w-4 h-4"></i><span>Ruangan</span>
            </a>
            <a href="{{ route('walikelas.riwayat') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-semibold text-sage-700 bg-sage-100/80 rounded-lg">
                <i data-lucide="clock" class="w-4 h-4"></i><span>Riwayat</span>
            </a>
            <a href="{{ route('walikelas.pengaturan') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-sage-50 rounded-lg">
                <i data-lucide="user" class="w-4 h-4"></i><span>Profil</span>
            </a>
        </div>

        <!-- MAIN CONTAINER -->
        <main class="p-6 md:p-8 flex-1 overflow-y-auto space-y-5 w-full">

            @if (! $selectedRoom)
                <div class="bg-white border border-slate-200/80 rounded-2xl p-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada ruangan aktif.</p>
                </div>
            @else
                <!-- FILTER BAR: JENIS RUANGAN & TANGGAL (KALENDER KE BELAKANG) -->
                <form id="riwayatFilterForm" method="GET" action="{{ route('walikelas.riwayat') }}" class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-4 flex-1">
                        <!-- Dropdown Jenis Ruangan -->
                        <div class="flex-1 max-w-xs">
                            <label for="roomSelect" class="block text-xs font-semibold text-slate-500 mb-1.5">Jenis Ruangan</label>
                            <div class="relative">
                                <select
                                    id="roomSelect"
                                    name="room_id"
                                    onchange="this.form.submit()"
                                    class="w-full appearance-none bg-sage-50/40 border border-slate-200 text-slate-800 py-2.5 pl-3.5 pr-10 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sage-600 focus:border-transparent cursor-pointer transition"
                                >
                                    @foreach ($rooms as $rOption)
                                        <option value="{{ $rOption->id }}" @selected($rOption->id === $selectedRoom->id)>
                                            {{ $rOption->name }} (Lantai {{ $rOption->floor }})
                                        </option>
                                    @endforeach
                                </select>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            </div>
                        </div>

                        <!-- Filter Kalender Tanggal ke Belakang -->
                        <div>
                            <label for="dateInput" class="block text-xs font-semibold text-slate-500 mb-1.5">Tanggal</label>
                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('walikelas.riwayat', ['room_id' => $selectedRoom->id, 'tanggal' => $prevDateStr]) }}"
                                    title="Hari sebelumnya"
                                    aria-label="Hari sebelumnya"
                                    class="w-10 h-10 rounded-xl bg-white border border-slate-200 hover:bg-sage-50 hover:border-sage-200 text-slate-700 flex items-center justify-center transition shrink-0"
                                >
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </a>

                                <div class="relative">
                                    <input
                                        type="date"
                                        id="dateInput"
                                        name="tanggal"
                                        value="{{ $selectedDateStr }}"
                                        max="{{ $todayStr }}"
                                        onchange="this.form.submit()"
                                        class="h-10 bg-sage-50/40 border border-slate-200 text-slate-800 px-3.5 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sage-600 focus:border-transparent cursor-pointer transition"
                                    >
                                </div>

                                @if ($nextDateStr)
                                    <a
                                        href="{{ route('walikelas.riwayat', ['room_id' => $selectedRoom->id, 'tanggal' => $nextDateStr]) }}"
                                        title="Hari berikutnya"
                                        aria-label="Hari berikutnya"
                                        class="w-10 h-10 rounded-xl bg-white border border-slate-200 hover:bg-sage-50 hover:border-sage-200 text-slate-700 flex items-center justify-center transition shrink-0"
                                    >
                                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                    </a>
                                @else
                                    <span
                                        class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-100 text-slate-300 flex items-center justify-center shrink-0 cursor-not-allowed"
                                        title="Sudah di tanggal hari ini"
                                    >
                                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                    </span>
                                @endif

                                @if (! $isToday)
                                    <a
                                        href="{{ route('walikelas.riwayat', ['room_id' => $selectedRoom->id, 'tanggal' => $todayStr]) }}"
                                        class="h-10 px-3.5 rounded-xl bg-sage-700 hover:bg-sage-800 text-white text-xs font-semibold inline-flex items-center transition shrink-0"
                                    >
                                        Hari ini
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <p class="text-xs text-slate-400 lg:pb-2.5">
                        @if ($isDummyData)
                            Data riwayat contoh • pilih tanggal ke belakang
                        @else
                            Data tercatat di sistem • pilih tanggal ke belakang
                        @endif
                    </p>
                </form>

                <!-- STATUS BANNER -->
                @if (! $isToday)
                    <div class="bg-sage-50 border border-sage-200/80 text-sage-900 rounded-xl px-4 py-2.5 text-sm flex items-center gap-2">
                        <i data-lucide="calendar" class="w-4 h-4 text-sage-700 shrink-0"></i>
                        <span>
                            Menampilkan arsip riwayat <strong>{{ $selectedRoom->name }}</strong> pada <strong>{{ $fullDateLabel }}</strong>@if ($isDummyData) (data contoh berbeda setiap ruangan dan tanggal)@endif.
                        </span>
                    </div>
                @elseif (! $isOnline)
                    <div class="bg-[#fdf2c7] border border-amber-200/80 text-amber-950 rounded-xl px-4 py-2.5 text-sm">
                        @if ($lastTimeOnly)
                            Sensor tidak terhubung. Angka di bawah adalah data terakhir pukul {{ $lastTimeOnly }}, bukan kondisi saat ini.
                        @else
                            Sensor belum terhubung. Belum ada data suhu dan kelembapan yang masuk dari ruangan ini.
                        @endif
                    </div>
                @elseif ($isTempWarning || $isHumWarning)
                    <div class="bg-[#fdf2c7] border border-amber-200/80 text-amber-950 rounded-xl px-4 py-2.5 text-sm flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-700 shrink-0"></i>
                        <span>
                            @if ($isTempWarning)
                                Suhu saat ini melewati batas {{ $tempMaxLabel }}°C. Buka jendela atau nyalakan AC/kipas.
                            @else
                                Kelembapan saat ini melewati batas {{ $selectedRoom->humidity_max }}%. Periksa ventilasi ruangan.
                            @endif
                        </span>
                    </div>
                @endif

                <!-- METRIC CARDS -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">
                    <!-- Card Suhu -->
                    <div class="bg-white border {{ $isTempWarning ? 'border-amber-200' : 'border-slate-200/80' }} rounded-2xl p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">
                            {{ $isOnline ? 'Suhu saat ini' : 'Suhu terakhir' }}
                        </p>
                        <p class="text-3xl sm:text-4xl font-bold {{ $isTempWarning ? 'text-amber-700' : 'text-slate-900' }} mt-2 tracking-tight">
                            @if ($latest)
                                {{ number_format((float) $latest->temperature, 1, ',', '.') }}°C
                            @else
                                —
                            @endif
                        </p>
                        <p class="text-xs mt-2 {{ $isTempWarning ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">
                            {{ $isOnline ? 'Status: ' : 'Status saat itu: ' }}{{ $tempStatus }}
                        </p>
                    </div>

                    <!-- Card Kelembapan -->
                    <div class="bg-white border {{ $isHumWarning ? 'border-amber-200' : 'border-slate-200/80' }} rounded-2xl p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">
                            {{ $isOnline ? 'Kelembapan saat ini' : 'Kelembapan terakhir' }}
                        </p>
                        <p class="text-3xl sm:text-4xl font-bold {{ $isHumWarning ? 'text-amber-700' : 'text-slate-900' }} mt-2 tracking-tight">
                            @if ($latest)
                                {{ $latest->humidity }}%
                            @else
                                —
                            @endif
                        </p>
                        <p class="text-xs mt-2 {{ $isHumWarning ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">
                            {{ $isOnline ? 'Status: ' : 'Status saat itu: ' }}{{ $humStatus }}
                        </p>
                    </div>

                    <!-- Card Rata-Rata Suhu -->
                    <div class="bg-sage-50 border border-sage-200/80 rounded-2xl p-5 shadow-sm">
                        <p class="text-xs font-medium text-sage-700">Rata-rata suhu</p>
                        <p class="text-3xl sm:text-4xl font-bold text-sage-900 mt-2 tracking-tight">
                            @if ($averageTemperature !== null)
                                {{ number_format($averageTemperature, 1, ',', '.') }}°C
                            @else
                                —
                            @endif
                        </p>
                        <p class="text-xs text-sage-700 mt-2">
                            Dari pembacaan {{ $isToday ? 'hari ini' : 'tanggal dipilih' }}
                        </p>
                    </div>

                    <!-- Card Rata-Rata Kelembapan -->
                    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">Rata-rata kelembapan</p>
                        <p class="text-3xl sm:text-4xl font-bold text-slate-900 mt-2 tracking-tight">
                            @if ($averageHumidity !== null)
                                {{ number_format($averageHumidity, 1, ',', '.') }}%
                            @else
                                —
                            @endif
                        </p>
                        <p class="text-xs text-slate-500 mt-2">
                            Dari pembacaan {{ $isToday ? 'hari ini' : 'tanggal dipilih' }}
                        </p>
                    </div>

                    <!-- Card Batas Suhu Normal -->
                    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">Batas suhu normal</p>
                        <p class="text-3xl sm:text-4xl font-bold text-slate-900 mt-2 tracking-tight">
                            ≤ {{ $tempMaxLabel }}°C
                        </p>
                        <p class="text-xs text-slate-500 mt-2">Kelembapan maksimal {{ $selectedRoom->humidity_max }}%</p>
                    </div>
                </div>

                <!-- MIDDLE 2-COLUMN SECTION -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <!-- Chart Suhu -->
                    <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $chartTitle }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    @if ($isOnline)
                                        Pembacaan langsung dibandingkan batas {{ $tempMaxLabel }}°C
                                    @elseif ($isToday)
                                        Riwayat terakhir sebelum sensor terputus
                                    @else
                                        Rekap suhu per jam pada {{ $shortDateLabel }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-3 text-xs">
                                @if ($isOnline)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold border border-emerald-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                        Data langsung
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                        Data historis
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if ($bars->isNotEmpty())
                            <div class="mt-auto overflow-x-auto pb-1">
                                <div class="min-w-[380px]">
                                    <div class="relative h-44 mt-7 border-b border-slate-200/80">
                                        <!-- Garis batas suhu normal -->
                                        <div
                                            class="absolute left-0 right-0 border-t border-dashed border-amber-400/90 pointer-events-none z-10"
                                            style="bottom: {{ $thresholdPercent }}%;"
                                        >
                                            <span class="absolute right-0 -top-5 text-[10px] font-semibold text-amber-700 bg-amber-50/95 px-1.5 py-0.5 rounded border border-amber-200/80">
                                                Batas {{ $tempMaxLabel }}°C
                                            </span>
                                        </div>

                                        <!-- Batang grafik -->
                                        <div class="relative z-20 flex items-end justify-between gap-2 sm:gap-3 h-full px-1">
                                            @foreach ($bars as $bar)
                                                @php
                                                    if ($bar['is_warning']) {
                                                        $barColor = $bar['is_live']
                                                            ? 'bg-amber-500 ring-2 ring-amber-200'
                                                            : 'bg-amber-500/90';
                                                        $labelColor = 'text-amber-700 font-semibold';
                                                    } elseif ($bar['is_live']) {
                                                        $barColor = 'bg-emerald-600 ring-2 ring-emerald-200';
                                                        $labelColor = 'text-emerald-700 font-bold';
                                                    } else {
                                                        $barColor = $isOnline ? 'bg-sage-700/85' : 'bg-sage-700';
                                                        $labelColor = 'text-slate-500 font-medium';
                                                    }
                                                @endphp
                                                <div class="flex-1 h-full flex items-end justify-center">
                                                    <div
                                                        class="relative w-full max-w-[78px] rounded-t-md {{ $barColor }} transition-all"
                                                        style="height: {{ $bar['height'] }}%;"
                                                        title="{{ $bar['time_label'] }} — {{ $bar['temp_label'] }}C{{ $bar['is_live'] ? ' (terkini)' : '' }}"
                                                    >
                                                        <span class="absolute left-1/2 -translate-x-1/2 -top-5 whitespace-nowrap text-xs {{ $labelColor }} tabular-nums bg-white/85 px-1 rounded">
                                                            {{ $bar['temp_label'] }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Label waktu -->
                                    <div class="flex items-start justify-between gap-2 sm:gap-3 px-1 mt-2">
                                        @foreach ($bars as $bar)
                                            <div class="flex-1 text-center">
                                                <span class="text-xs tabular-nums {{ $bar['is_live'] ? 'font-bold text-emerald-700' : 'text-slate-500' }}">
                                                    {{ $bar['is_live'] ? 'Sekarang' : $bar['time_label'] }}
                                                </span>
                                                @if ($bar['is_live'])
                                                    <span class="block text-[10px] text-slate-400 tabular-nums leading-tight">{{ $bar['time_label'] }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Legenda ringkas -->
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-2.5 h-2.5 rounded-sm bg-sage-700"></span> Normal
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Melewati batas
                                        </span>
                                        @if ($isOnline)
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="w-2.5 h-2.5 rounded-sm bg-emerald-600 ring-1 ring-emerald-200"></span> Pembacaan terkini
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="flex-1 min-h-[180px] flex flex-col items-center justify-center text-center text-slate-400">
                                <i data-lucide="bar-chart-3" class="w-8 h-8 mb-2 opacity-60"></i>
                                <p class="text-sm font-medium text-slate-500">Belum ada data suhu untuk ditampilkan.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Info Sensor & Riwayat Peringatan -->
                    <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm flex flex-col justify-between gap-6">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 mb-3">Info sensor</h3>

                            <dl class="divide-y divide-slate-100 text-sm">
                                <div class="flex items-center justify-between gap-3 py-2.5">
                                    <dt class="text-slate-500">ID sensor</dt>
                                    <dd class="font-bold text-slate-800 font-mono text-xs">{{ $sensorId }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-2.5">
                                    <dt class="text-slate-500">Koneksi</dt>
                                    <dd class="font-bold {{ $isOnline ? 'text-emerald-700' : 'text-slate-800' }}">
                                        @if (! $isToday)
                                            Arsip
                                        @else
                                            {{ $isOnline ? 'Terhubung' : 'Terputus' }}
                                        @endif
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-2.5">
                                    <dt class="text-slate-500">Terakhir aktif</dt>
                                    <dd class="font-bold text-slate-800 tabular-nums text-right">{{ $lastActiveLabel }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div>
                            <h3 class="text-base font-bold text-slate-900 mb-2">Riwayat peringatan</h3>

                            @if ($warnings->isNotEmpty())
                                <ul class="space-y-2">
                                    @foreach ($warnings as $warn)
                                        <li class="flex items-center justify-between gap-2 text-xs bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
                                            <span class="font-medium text-amber-900">
                                                {{ number_format((float) $warn->temperature, 1, ',', '.') }}°C • {{ $warn->humidity }}%
                                            </span>
                                            <span class="text-amber-700 tabular-nums">{{ $warn->recorded_at->format('H.i') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-slate-500">
                                    {{ $isToday ? 'Belum ada peringatan hari ini.' : 'Tidak ada peringatan pada tanggal ini.' }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- ANALISIS AI CARD -->
                <div class="rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden bg-white">
                    <div class="bg-sage-700 text-white px-6 py-5">
                        <div class="flex items-center gap-2 text-sage-100 text-xs sm:text-sm font-medium">
                            <i data-lucide="sparkles" class="w-4 h-4"></i>
                            <span>Analisis AI</span>
                        </div>
                        <p class="text-lg sm:text-xl font-bold mt-2 leading-snug">
                            {{ $analysis['headline'] }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6 px-6 py-5">
                        <div class="pl-4 border-l-2 border-slate-200">
                            <p class="text-xs font-medium text-slate-500">{{ $analysis['delta_title'] }}</p>
                            <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1 tabular-nums">{{ $analysis['delta_value'] }}</p>
                            <p class="text-xs text-slate-500 mt-1">{{ $analysis['delta_sub'] }}</p>
                        </div>
                        <div class="pl-4 border-l-2 border-slate-200">
                            <p class="text-xs font-medium text-slate-500">Suhu puncak</p>
                            <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1 tabular-nums">{{ $analysis['peak_value'] }}</p>
                            <p class="text-xs text-slate-500 mt-1">{{ $analysis['peak_sub'] }}</p>
                        </div>
                        <div class="pl-4 border-l-2 border-slate-200">
                            <p class="text-xs font-medium text-slate-500">{{ $analysis['gap_title'] }}</p>
                            <p class="text-2xl sm:text-3xl font-bold {{ $analysis['gap_sub'] === 'Melewati batas normal' ? 'text-amber-700' : 'text-slate-900' }} mt-1 tabular-nums">
                                {{ $analysis['gap_value'] }}
                            </p>
                            <p class="text-xs {{ $analysis['gap_sub'] === 'Melewati batas normal' ? 'text-amber-700 font-medium' : 'text-slate-500' }} mt-1">
                                {{ $analysis['gap_sub'] }}
                            </p>
                        </div>
                    </div>

                    @if ($isToday && ! $isOnline)
                        <div class="bg-[#fdf2c7] border-t border-amber-200/80 text-amber-950 px-6 py-3 text-xs sm:text-sm">
                            @if ($lastTimeOnly)
                                Sensor tidak aktif. Analisis hanya mencakup data sampai pukul {{ $lastTimeOnly }}.
                            @else
                                Sensor tidak aktif. Belum ada data yang dapat dianalisis.
                            @endif
                        </div>
                    @elseif (! $isToday)
                        <div class="bg-sage-50 border-t border-sage-200/70 text-sage-900 px-6 py-3 text-xs sm:text-sm">
                            Arsip tanggal {{ $fullDateLabel }}. Analisis mencakup seluruh pembacaan dari pukul {{ $bars->first()['time_label'] ?? '—' }} sampai {{ $lastTimeOnly ?? '—' }}.
                        </div>
                    @endif
                </div>
            @endif

        </main>
    </div>

    <script>
        lucide.createIcons();

        function toggleMobileMenu() {
            document.getElementById('mobileMenu').classList.toggle('hidden');
        }
    </script>
</body>
</html>
