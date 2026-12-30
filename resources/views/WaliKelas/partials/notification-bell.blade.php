@php
    $dari = $dari ?? 'dashboard';
    $unreadNotifCount = $unreadNotifCount ?? 0;
@endphp

<a
    href="{{ route('walikelas.notifikasi', ['dari' => $dari]) }}"
    title="Notifikasi{{ $unreadNotifCount > 0 ? ' (' . $unreadNotifCount . ' belum dibaca)' : '' }}"
    aria-label="Notifikasi"
    class="group relative p-2.5 bg-sage-50 text-slate-600 hover:bg-sage-600 hover:text-white hover:border-sage-600 rounded-xl border border-sage-100 transition"
>
    <i data-lucide="bell" class="w-5 h-5"></i>
    @if ($unreadNotifCount > 0)
        <span class="absolute top-2 right-2 w-2.5 h-2.5 bg-red-500 rounded-full ring-2 ring-white group-hover:ring-sage-600 transition"></span>
    @endif
</a>
