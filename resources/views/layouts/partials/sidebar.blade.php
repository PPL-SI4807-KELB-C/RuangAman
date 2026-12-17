{{-- Sidebar navigasi untuk pengguna yang login (PKBC-66).
     Layar lebar: menempel di kiri, bisa diciutkan jadi deret ikon.
     Layar kecil: laci yang dibuka tombol "Buka menu" di header. --}}
@php
    $menuSidebar = app(\App\Services\MenuSidebar::class)->untuk(Auth::user(), (int) ($jumlahNotifikasiBelumDibaca ?? 0));
    $ikonSidebar = [
        'dashboard' => 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z',
        'lonceng' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
        'dokumen' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'obrolan' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
        'buku' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        'perisai' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'grup' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        'pengguna' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'bola-dunia' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
    ];
    $penggunaSidebar = Auth::user();
    $inisialSidebar = mb_strtoupper(mb_substr($penggunaSidebar->nama_tampilan ?: 'R', 0, 1));
@endphp

{{-- Lapisan gelap di belakang laci (layar kecil) --}}
<div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-neutral-900/40 lg:hidden" aria-hidden="true"></div>

<aside id="sidebar-navigasi" aria-label="Navigasi samping"
       class="fixed inset-y-0 left-0 z-50 flex w-72 shrink-0 -translate-x-full flex-col border-r border-neutral-200 bg-white transition-[transform,width] duration-200 motion-reduce:transition-none lg:sticky lg:top-0 lg:z-30 lg:h-screen lg:translate-x-0"
       :class="[sidebarOpen ? 'translate-x-0!' : '', ciut ? 'lg:w-[4.75rem]' : 'lg:w-64']">

    {{-- Logo + tombol ciutkan / tutup --}}
    <div class="flex items-center justify-between gap-2 border-b border-neutral-200/70 px-4 py-4" :class="ciut && 'lg:justify-center lg:px-2'">
        <a href="{{ url('/') }}" class="rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900" aria-label="RuangAman — beranda">
            <x-logo x-show="!ciut" />
            <x-logo :wordmark="false" x-show="ciut" x-cloak />
        </a>
        <button type="button" @click="alihCiut()" x-show="!ciut"
                class="hidden h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 text-neutral-500 transition-colors hover:bg-neutral-50 hover:text-neutral-900 lg:inline-flex"
                aria-label="Ciutkan menu" title="Ciutkan menu">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" /></svg>
        </button>
        <button type="button" @click="sidebarOpen = false"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-neutral-500 hover:bg-neutral-100 lg:hidden"
                aria-label="Tutup menu">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
    </div>
    <button type="button" @click="alihCiut()" x-show="ciut" x-cloak
            class="mx-auto mt-3 hidden h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900 lg:inline-flex"
            aria-label="Lebarkan menu" title="Lebarkan menu">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" /></svg>
    </button>

    {{-- Daftar menu --}}
    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Menu aplikasi">
        @foreach ($menuSidebar as $seksi)
            <div>
                @if ($seksi['judul'])
                    <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-neutral-500" :class="ciut && 'lg:sr-only'">{{ $seksi['judul'] }}</p>
                @endif
                <ul class="space-y-1">
                    @foreach ($seksi['item'] as $item)
                        <li>
                            @if (isset($item['anak']))
                                {{-- Grup dengan submenu --}}
                                <div x-data="{ buka: @js($item['aktif']) }">
                                    <button type="button" @click="ciut ? (alihCiut(), buka = true) : (buka = !buka)" :aria-expanded="buka.toString()"
                                            title="{{ $item['label'] }}"
                                            class="group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors {{ $item['aktif'] ? 'text-brand-700' : 'text-neutral-700 hover:bg-neutral-50 hover:text-neutral-900' }}"
                                            :class="ciut && 'lg:justify-center lg:px-0'">
                                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $ikonSidebar[$item['ikon']] }}" /></svg>
                                        <span class="flex-1 text-left" :class="ciut && 'lg:sr-only'">{{ $item['label'] }}</span>
                                        <svg class="h-4 w-4 shrink-0 text-neutral-400 transition-transform motion-reduce:transition-none" :class="[buka && 'rotate-180', ciut && 'lg:hidden']" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                    </button>
                                    <ul x-show="buka && !(ciut && layarLebar)" @if (! $item['aktif']) x-cloak @endif
                                        class="ml-5 mt-1 space-y-0.5 border-l border-neutral-200 pl-3">
                                        @foreach ($item['anak'] as $anak)
                                            <li>
                                                <a href="{{ $anak['url'] }}" @if ($anak['aktif']) aria-current="page" @endif
                                                   class="flex items-center justify-between rounded-lg px-3 py-2 text-sm transition-colors {{ $anak['aktif'] ? 'bg-brand-50 font-semibold text-brand-700' : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' }}">
                                                    <span>{{ $anak['label'] }}</span>
                                                    @if (($anak['lencana'] ?? 0) > 0)
                                                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-safety-rose px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $anak['lencana'] > 99 ? '99+' : $anak['lencana'] }}</span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @else
                                {{-- Tautan langsung --}}
                                <a href="{{ $item['url'] }}" title="{{ $item['label'] }}" @if ($item['aktif']) aria-current="page" @endif
                                   class="relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors {{ $item['aktif'] ? 'bg-brand-50 text-brand-700' : 'text-neutral-700 hover:bg-neutral-50 hover:text-neutral-900' }}"
                                   :class="ciut && 'lg:justify-center lg:px-0'">
                                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $ikonSidebar[$item['ikon']] }}" /></svg>
                                    <span class="flex-1" :class="ciut && 'lg:sr-only'">{{ $item['label'] }}</span>
                                    @if (($item['lencana'] ?? 0) > 0)
                                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-safety-rose px-1.5 py-0.5 text-[10px] font-bold text-white"
                                              :class="ciut && 'lg:absolute lg:right-1.5 lg:top-1'">{{ $item['lencana'] > 99 ? '99+' : $item['lencana'] }}</span>
                                    @endif
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Kartu pengguna + keluar --}}
    <div class="border-t border-neutral-200/70 p-3">
        <div class="flex items-center gap-3 rounded-lg px-2 py-2" :class="ciut && 'lg:justify-center lg:px-0'">
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white" aria-hidden="true">{{ $inisialSidebar }}</span>
            <div class="min-w-0 flex-1" :class="ciut && 'lg:sr-only'">
                <p class="truncate text-sm font-semibold text-neutral-900">{{ $penggunaSidebar->nama_tampilan }}</p>
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-neutral-500">{{ $penggunaSidebar->role?->nama_role ?? 'Pengguna' }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" title="Keluar Akun"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-safety-rose transition-colors hover:bg-red-50"
                    :class="ciut && 'lg:justify-center lg:px-0'">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                <span :class="ciut && 'lg:sr-only'">Keluar Akun</span>
            </button>
        </form>
    </div>
</aside>
