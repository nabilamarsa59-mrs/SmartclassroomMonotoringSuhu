@php
    $activeMenu = $activeMenu ?? match (true) {
        request()->routeIs('walikelas.dashboard') => 'dashboard',
        request()->routeIs('walikelas.ruangan') => 'ruangan',
        request()->routeIs('walikelas.riwayat') => 'riwayat',
        request()->routeIs('walikelas.pengaturan') => 'pengaturan',
        default => 'dashboard',
    };

    $userName = Auth::user()?->name ?? 'Bu Nabila';
    $initials = strcasecmp(trim($userName), 'Bu Nabila') === 0
        ? 'NB'
        : strtoupper(collect(preg_split('/\s+/', trim($userName)))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));

    $navItems = [
        ['key' => 'dashboard',  'route' => 'walikelas.dashboard',  'icon' => 'home',        'label' => 'Beranda'],
        ['key' => 'ruangan',    'route' => 'walikelas.ruangan',    'icon' => 'layout-grid', 'label' => 'Ruangan'],
        ['key' => 'riwayat',    'route' => 'walikelas.riwayat',    'icon' => 'clock',       'label' => 'Riwayat'],
        ['key' => 'pengaturan', 'route' => 'walikelas.pengaturan', 'icon' => 'user',        'label' => 'Profil'],
    ];
@endphp

<!-- SIDEBAR -->
<aside class="w-64 bg-white border-r border-sage-100 flex flex-col justify-between hidden md:flex shrink-0 min-h-screen">
    <div>
        <!-- Header Brand -->
        <div class="h-20 px-6 flex items-center gap-3 border-b border-sage-100 shrink-0">
            <div class="w-10 h-10 rounded-xl bg-sage-100 flex items-center justify-center text-sage-600 font-bold">
                <i data-lucide="thermometer" class="w-6 h-6"></i>
            </div>
            <div>
                <h1 class="font-bold text-slate-800 text-base leading-tight">SmartClassroom</h1>
                <p class="text-xs text-slate-500">Monitoring Suhu Ruangan</p>
            </div>
        </div>

        <!-- Profile Info -->
        <div class="p-4 mx-4 my-4 bg-sage-50 rounded-xl border border-sage-100 flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-sage-200 flex items-center justify-center text-sage-700 font-semibold text-sm shrink-0">
                {{ $initials }}
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-slate-800 truncate" id="sidebarUserName">{{ $userName }}</p>
                <p class="text-xs text-slate-500">Guru</p>
            </div>
        </div>

        <!-- Nav Links -->
        <nav class="px-4 space-y-1">
            @foreach ($navItems as $item)
                @php $isActive = $activeMenu === $item['key']; @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 px-4 py-3 text-sm {{ $isActive ? 'font-semibold text-sage-700 bg-sage-100/80' : 'font-medium text-slate-600 hover:bg-sage-50 hover:text-sage-700' }} rounded-xl transition"
                    @if ($isActive) aria-current="page" @endif
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    <!-- Logout Button -->
    <div class="p-4 border-t border-sage-100">
        @if (!empty($useConfirmLogout))
            <button type="button" onclick="confirmLogout()" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-600 hover:bg-red-50 rounded-xl transition text-left">
                <i data-lucide="log-out" class="w-5 h-5"></i>
                <span>Keluar</span>
            </button>
        @else
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-600 hover:bg-red-50 rounded-xl transition text-left">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                    <span>Keluar</span>
                </button>
            </form>
        @endif
    </div>
</aside>
