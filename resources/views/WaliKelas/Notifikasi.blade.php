<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SmartClassroom - Notifikasi</title>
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

    @include('WaliKelas.partials.sidebar', ['activeMenu' => $activeMenu])

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- TOP HEADER NAVBAR (Konsisten dengan halaman utama Guru) -->
        <header class="h-20 bg-white border-b border-sage-100 px-6 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleMobileMenu()" class="md:hidden text-slate-600 hover:text-slate-900 shrink-0" aria-label="Buka menu">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
                <div class="min-w-0">
                    <h2 class="text-xl font-bold text-slate-800 leading-tight">Notifikasi</h2>
                    <p id="unreadCountText" class="text-xs text-slate-500">
                        {{ $unreadCount > 0 ? $unreadCount . ' belum dibaca' : 'Semua notifikasi sudah dibaca' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <form id="markAllForm" method="POST" action="{{ route('walikelas.notifikasi.baca-semua') }}">
                    @csrf
                    <button
                        id="markAllBtn"
                        type="submit"
                        class="text-xs sm:text-sm font-semibold transition {{ $unreadCount > 0 ? 'text-slate-800 hover:text-sage-700' : 'text-slate-400 cursor-default' }}"
                        {{ $unreadCount === 0 ? 'disabled' : '' }}
                    >
                        Tandai semua dibaca
                    </button>
                </form>
                <a
                    href="{{ $backUrl }}"
                    aria-label="Tutup notifikasi"
                    title="Tutup"
                    class="w-9 h-9 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 flex items-center justify-center transition shadow-sm"
                >
                    <i data-lucide="x" class="w-4 h-4 stroke-[2.2]"></i>
                </a>
            </div>
        </header>

        <!-- MOBILE DRAWER -->
        <div id="mobileMenu" class="md:hidden hidden bg-white border-b border-sage-100 px-4 py-3 space-y-1">
            @foreach ([
                ['key' => 'dashboard',  'route' => 'walikelas.dashboard',  'icon' => 'home',        'label' => 'Beranda'],
                ['key' => 'ruangan',    'route' => 'walikelas.ruangan',    'icon' => 'layout-grid', 'label' => 'Ruangan'],
                ['key' => 'riwayat',    'route' => 'walikelas.riwayat',    'icon' => 'clock',       'label' => 'Riwayat'],
                ['key' => 'pengaturan', 'route' => 'walikelas.pengaturan', 'icon' => 'user',        'label' => 'Profil'],
            ] as $item)
                @php $isActive = $activeMenu === $item['key']; @endphp
                <a href="{{ route($item['route']) }}" class="flex items-center gap-3 px-3 py-2 text-sm {{ $isActive ? 'font-semibold text-sage-700 bg-sage-100/80' : 'font-medium text-slate-600 hover:bg-sage-50 hover:text-sage-700' }} rounded-lg">
                    <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4"></i><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>

        <!-- MAIN CONTENT -->
        <main class="flex-1 p-6 md:p-8 max-w-5xl w-full">

            <!-- FILTER TABS -->
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    onclick="setFilter('all')"
                    id="filter-all"
                    class="filter-tab px-5 py-2 rounded-xl text-sm font-medium border border-sage-700 bg-sage-700 text-white transition"
                >
                    Semua
                </button>
                <button
                    type="button"
                    onclick="setFilter('peringatan')"
                    id="filter-peringatan"
                    class="filter-tab px-5 py-2 rounded-xl text-sm font-medium border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition"
                >
                    Peringatan
                </button>
                <button
                    type="button"
                    onclick="setFilter('sensor')"
                    id="filter-sensor"
                    class="filter-tab px-5 py-2 rounded-xl text-sm font-medium border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition"
                >
                    Sensor
                </button>
            </div>

            <!-- NOTIFICATION LIST -->
            <div id="notifContainer" class="mt-6 space-y-6">
                @forelse ($groups as $label => $items)
                    <section class="notif-group space-y-3" data-group="{{ $label }}">
                        <h3 class="text-sm font-bold text-slate-800">{{ $label }}</h3>

                        @foreach ($items as $item)
                            @php
                                $iconBoxClass = match ($item['type']) {
                                    'warning' => 'bg-amber-100/90 text-amber-900',
                                    'offline' => 'bg-slate-100 text-slate-700',
                                    default => 'bg-sage-100/80 text-sage-800',
                                };
                            @endphp
                            <div
                                class="notif-card bg-white border border-slate-200/80 hover:border-sage-200 rounded-2xl px-4 sm:px-5 py-4 flex items-center gap-4 transition cursor-pointer"
                                data-id="{{ $item['id'] }}"
                                data-category="{{ $item['category'] }}"
                                data-read="{{ $item['is_read'] ? '1' : '0' }}"
                                onclick="markSingleRead(this)"
                            >
                                <!-- Icon Box -->
                                <div class="w-11 h-11 rounded-xl {{ $iconBoxClass }} flex items-center justify-center shrink-0">
                                    @if ($item['type'] === 'warning')
                                        <span class="text-base font-bold leading-none">!</span>
                                    @elseif ($item['type'] === 'offline')
                                        <i data-lucide="x" class="w-4 h-4 stroke-[2.4]"></i>
                                    @else
                                        <i data-lucide="check" class="w-4 h-4 stroke-[2.4]"></i>
                                    @endif
                                </div>

                                <!-- Text -->
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-900 leading-snug">{{ $item['title'] }}</p>
                                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5 leading-snug">{{ $item['message'] }}</p>
                                </div>

                                <!-- Time & Unread Dot -->
                                <div class="flex items-center gap-3 shrink-0 self-center">
                                    <span class="text-xs font-medium text-slate-400 tabular-nums">{{ $item['time_label'] }}</span>
                                    <span class="unread-dot w-2.5 h-2.5 rounded-full {{ $item['is_read'] ? 'bg-transparent' : 'bg-red-500' }}"></span>
                                </div>
                            </div>
                        @endforeach
                    </section>
                @empty
                    <div class="bg-white border border-slate-200/80 rounded-2xl p-10 text-center">
                        <div class="w-12 h-12 rounded-xl bg-sage-50 text-sage-600 flex items-center justify-center mx-auto">
                            <i data-lucide="bell-off" class="w-6 h-6"></i>
                        </div>
                        <p class="text-sm font-semibold text-slate-800 mt-3">Belum ada notifikasi</p>
                        <p class="text-xs text-slate-500 mt-1">Semua ruangan terpantau dalam kondisi normal.</p>
                    </div>
                @endforelse

                <!-- Empty state saat filter tidak memiliki hasil -->
                <div id="emptyFilterState" class="hidden bg-white border border-slate-200/80 rounded-2xl p-10 text-center">
                    <div class="w-12 h-12 rounded-xl bg-sage-50 text-sage-600 flex items-center justify-center mx-auto">
                        <i data-lucide="inbox" class="w-6 h-6"></i>
                    </div>
                    <p class="text-sm font-semibold text-slate-800 mt-3">Tidak ada notifikasi di kategori ini</p>
                    <p class="text-xs text-slate-500 mt-1">Coba pilih filter "Semua" untuk melihat seluruh notifikasi.</p>
                </div>
            </div>
        </main>
    </div>

    <script>
        lucide.createIcons();

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function toggleMobileMenu() {
            document.getElementById('mobileMenu').classList.toggle('hidden');
        }

        function setFilter(category) {
            document.querySelectorAll('.filter-tab').forEach(btn => {
                btn.className = 'filter-tab px-5 py-2 rounded-xl text-sm font-medium border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition';
            });

            const activeBtn = document.getElementById(`filter-${category}`);
            if (activeBtn) {
                activeBtn.className = 'filter-tab px-5 py-2 rounded-xl text-sm font-medium border border-sage-700 bg-sage-700 text-white transition';
            }

            let visibleTotal = 0;

            document.querySelectorAll('.notif-group').forEach(group => {
                let visibleInGroup = 0;

                group.querySelectorAll('.notif-card').forEach(card => {
                    const match = category === 'all' || card.dataset.category === category;
                    card.classList.toggle('hidden', !match);
                    if (match) visibleInGroup++;
                });

                group.classList.toggle('hidden', visibleInGroup === 0);
                visibleTotal += visibleInGroup;
            });

            const emptyFilter = document.getElementById('emptyFilterState');
            if (document.querySelectorAll('.notif-card').length > 0) {
                emptyFilter.classList.toggle('hidden', visibleTotal > 0);
            }
        }

        function updateUnreadUI(count) {
            const label = document.getElementById('unreadCountText');
            const btn = document.getElementById('markAllBtn');

            label.textContent = count > 0 ? `${count} belum dibaca` : 'Semua notifikasi sudah dibaca';

            if (count > 0) {
                btn.disabled = false;
                btn.className = 'text-xs sm:text-sm font-semibold transition text-slate-800 hover:text-sage-700';
            } else {
                btn.disabled = true;
                btn.className = 'text-xs sm:text-sm font-semibold transition text-slate-400 cursor-default';
            }
        }

        async function markSingleRead(card) {
            if (card.dataset.read === '1') return;

            const dot = card.querySelector('.unread-dot');
            card.dataset.read = '1';
            dot.classList.remove('bg-red-500');
            dot.classList.add('bg-transparent');

            try {
                const res = await fetch('{{ route('walikelas.notifikasi.baca') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ id: card.dataset.id }),
                });

                if (res.ok) {
                    const data = await res.json();
                    updateUnreadUI(data.unread_count);
                }
            } catch (e) {
                // fallback hitung lokal jika request gagal sementara
                const remaining = document.querySelectorAll('.notif-card[data-read="0"]').length;
                updateUnreadUI(remaining);
            }
        }

        document.getElementById('markAllForm').addEventListener('submit', async function (e) {
            e.preventDefault();

            document.querySelectorAll('.notif-card').forEach(card => {
                card.dataset.read = '1';
                const dot = card.querySelector('.unread-dot');
                dot.classList.remove('bg-red-500');
                dot.classList.add('bg-transparent');
            });
            updateUnreadUI(0);

            try {
                await fetch(this.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
            } catch (err) {
                // abaikan error jaringan sementara
            }
        });
    </script>
</body>
</html>
