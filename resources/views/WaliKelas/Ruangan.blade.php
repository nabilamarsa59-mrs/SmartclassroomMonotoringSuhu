<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartClassroom - Ruangan</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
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

    @include('WaliKelas.partials.sidebar', ['activeMenu' => 'ruangan'])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0">
        
        <!-- TOP HEADER NAVBAR -->
        <header class="bg-white border-b border-sage-100 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button class="md:hidden text-slate-600 hover:text-slate-900">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Ruangan</h2>
                    <p class="text-xs text-slate-500">Pantau kondisi setiap ruang kelas</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <a href="{{ route('walikelas.notifikasi', ['dari' => 'ruangan']) }}" title="Notifikasi" class="relative p-2.5 bg-sage-50 text-slate-600 hover:text-sage-700 rounded-xl border border-sage-100 transition">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                    <span class="absolute top-2 right-2 w-2.5 h-2.5 bg-amber-500 rounded-full ring-2 ring-white"></span>
                </a>
            </div>
        </header>

        <!-- MAIN CONTAINER -->
        <main class="p-6 md:p-8 flex-1 overflow-y-auto space-y-6 max-w-7xl">
            
            <!-- SEARCH AND FILTER BAR -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                
                <!-- Search Input -->
                <div class="relative flex-1 max-w-md">
                    <i data-lucide="search" class="w-5 h-5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input 
                        type="text" 
                        id="searchInput"
                        onkeyup="filterRooms()"
                        placeholder="Cari ruangan..." 
                        class="w-full pl-11 pr-4 py-2.5 bg-white border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-2 focus:ring-sage-600 focus:border-transparent transition shadow-sm placeholder-slate-400"
                    >
                </div>

                <!-- Filter Category Pills -->
                <div class="flex items-center gap-2">
                    <button 
                        onclick="setFilter('all')" 
                        id="btn-filter-all"
                        class="filter-btn px-5 py-2 rounded-xl text-sm font-semibold transition bg-sage-600 text-white shadow-sm"
                    >
                        Semua
                    </button>
                    <button 
                        onclick="setFilter('normal')" 
                        id="btn-filter-normal"
                        class="filter-btn px-5 py-2 rounded-xl text-sm font-semibold transition bg-white text-slate-600 hover:bg-slate-50 border border-slate-200"
                    >
                        Normal
                    </button>
                    <button 
                        onclick="setFilter('warning')" 
                        id="btn-filter-warning"
                        class="filter-btn px-5 py-2 rounded-xl text-sm font-semibold transition bg-white text-slate-600 hover:bg-slate-50 border border-slate-200"
                    >
                        Peringatan
                    </button>
                </div>
            </div>

<div id="roomGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse ($rooms as $room)
        @php
            $r = $room->latestReading;
            $warn = $room->status === 'warning';
        @endphp
        <a href="{{ route('walikelas.ruangan.show', $room) }}"
           class="room-card bg-white border {{ $warn ? 'border-amber-200/80 hover:border-amber-300' : 'border-slate-100 hover:border-sage-200' }} p-5 rounded-2xl flex items-center justify-between shadow-sm transition cursor-pointer group"
           data-status="{{ $room->status }}" data-name="{{ strtolower($room->name) }}">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full border-2 {{ $warn ? 'border-amber-600 bg-amber-50 text-amber-600' : 'border-sage-600 bg-sage-50 text-sage-600' }} flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $warn ? 'thermometer-sun' : 'thermometer' }}" class="w-6 h-6"></i>
                </div>
                <div>
                    <h5 class="font-bold text-slate-800 text-base">{{ $room->name }}</h5>
                    <p class="text-xs text-slate-400 font-medium">
                        Lantai {{ $room->floor }} • {{ $r && $r->recorded_at->gt(now()->subMinutes(10)) ? 'Sensor aktif' : 'Sensor tidak aktif' }}
                    </p>
                    @if ($r)
                        <p class="text-xs {{ $warn ? 'text-amber-700' : 'text-slate-600' }} font-semibold mt-1">
                            {{ number_format($r->temperature, 1, ',', '.') }}°C
                            <span class="text-slate-300 font-normal">|</span>
                            {{ $r->humidity }}% kelembapan
                        </p>
                    @else
                        <p class="text-xs text-slate-400 mt-1">Belum ada data</p>
                    @endif
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-semibold {{ $warn ? 'bg-amber-100 text-amber-800' : 'bg-sage-100 text-sage-800' }} px-3 py-1 rounded-full">
                    {{ $warn ? 'Peringatan' : 'Normal' }}
                </span>
                <i data-lucide="chevron-right" class="w-5 h-5 text-slate-400 group-hover:translate-x-1 transition"></i>
            </div>
        </a>
    @empty
        <p class="text-sm text-slate-500">Belum ada ruangan.</p>
    @endforelse
</div>

<div class="pt-6">
    <h4 class="text-base font-bold text-slate-800 mb-3">Ringkasan</h4>
    <div class="grid grid-cols-3 gap-4 max-w-2xl">
        @foreach ([['RUANGAN', $total], ['NORMAL', $normal], ['PERINGATAN', $warning]] as [$label, $val])
            <div class="bg-white border border-slate-200 p-4 rounded-2xl text-center shadow-sm">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">{{ $label }}</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $val }}</p>
            </div>
        @endforeach
    </div>
</div>

        </main>
    </div>

    <!-- JavaScript Logic for Filtering & Search -->
    <script>
        lucide.createIcons();

        let currentFilter = 'all';

        function setFilter(filterType) {
            currentFilter = filterType;

            // Update Active Pill Styles
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.className = 'filter-btn px-5 py-2 rounded-xl text-sm font-semibold transition bg-white text-slate-600 hover:bg-slate-50 border border-slate-200';
            });

            const activeBtn = document.getElementById(`btn-filter-${filterType}`);
            if (activeBtn) {
                activeBtn.className = 'filter-btn px-5 py-2 rounded-xl text-sm font-semibold transition bg-sage-600 text-white shadow-sm';
            }

            filterRooms();
        }

        function filterRooms() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.room-card');

            cards.forEach(card => {
                const roomName = card.getAttribute('data-name');
                const roomStatus = card.getAttribute('data-status');

                const matchesSearch = roomName.includes(query);
                const matchesFilter = (currentFilter === 'all') || (roomStatus === currentFilter);

                if (matchesSearch && matchesFilter) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>