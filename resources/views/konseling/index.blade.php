@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full">
    {{-- Hero --}}
    <section class="w-full bg-white pt-14 pb-10 sm:pt-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-8 space-y-3">
                <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">
                    Layanan Pendampingan Psikososial
                </p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-neutral-900 tracking-tight leading-[1.15]">
                    Pesan Jadwal Konseling
                </h1>
                <p class="mt-3 text-sm text-neutral-600 leading-relaxed max-w-xl">
                    Pilih konselor profesional, tentukan metode layanan (online atau offline), dan amankan slot waktu konseling yang paling nyaman bagi Anda.
                </p>
            </div>

            <div class="lg:col-span-4 lg:pt-9 flex flex-col gap-3">
                <x-button href="{{ route('konseling.jadwal-saya') }}" variant="secondary" size="md" class="w-full">
                    <span>Jadwal Konseling Saya</span>
                    @if ($jumlahJadwalSaya > 0)
                        <span class="ml-1 inline-flex items-center justify-center rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-semibold text-white">
                            {{ $jumlahJadwalSaya }}
                        </span>
                    @endif
                </x-button>
                <p class="text-[11px] text-neutral-600 leading-relaxed">
                    Identitas Anda tetap terjaga sebagai alias. Tautan pertemuan atau lokasi tatap muka ditampilkan setelah pemesanan dikonfirmasi.
                </p>
            </div>
        </div>
    </section>

    {{-- Katalog Konselor & Slot Tersedia (Mockup 4.5.5) --}}
    <section class="w-full bg-surface border-t border-neutral-200/70 py-14 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            {{-- Kolom Kiri: Pilih Konselor & Mode Layanan --}}
            <aside class="lg:col-span-4 space-y-6">
                <x-card>
                    <h2 class="text-sm font-semibold text-neutral-900">Pilih Konselor</h2>
                    <p class="mt-1 text-[11px] text-neutral-600">Saring slot berdasarkan konselor pendamping.</p>

                    <div class="mt-4 space-y-2.5">
                        <a
                            href="{{ route('konseling.index', array_filter(['metode' => $selectedMetode, 'tanggal' => $selectedTanggal])) }}"
                            class="block rounded-lg border p-3.5 transition-colors {{ $selectedKonselorId === '' ? 'border-brand-600 bg-brand-50/40 ring-1 ring-brand-600/30' : 'border-neutral-200 bg-white hover:bg-neutral-50' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-neutral-900">Semua Konselor Aktif</span>
                                <span class="text-[11px] font-medium text-neutral-600">{{ $konselorAktif->sum('slot_tersedia_count') }} slot</span>
                            </div>
                        </a>

                        @forelse ($konselorAktif as $konselor)
                            <a
                                href="{{ route('konseling.index', array_filter(['konselor_id' => $konselor->konselor_id, 'metode' => $selectedMetode, 'tanggal' => $selectedTanggal])) }}"
                                class="block rounded-lg border p-3.5 transition-colors {{ $selectedKonselorId === (string) $konselor->konselor_id ? 'border-brand-600 bg-brand-50/40 ring-1 ring-brand-600/30' : 'border-neutral-200 bg-white hover:bg-neutral-50' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-neutral-900">{{ $konselor->nama }}</p>
                                        <p class="mt-0.5 text-[11px] text-neutral-600">{{ $konselor->spesialisasi }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-700">
                                        {{ (int) $konselor->slot_tersedia_count }} slot
                                    </span>
                                </div>
                                @if ($konselor->bio)
                                    <p class="mt-2 line-clamp-2 text-[11px] leading-relaxed text-neutral-600">
                                        {{ $konselor->bio }}
                                    </p>
                                @endif
                            </a>
                        @empty
                            <p class="text-xs text-neutral-600">Belum ada konselor berstatus aktif saat ini.</p>
                        @endforelse
                    </div>
                </x-card>

                <x-card>
                    <h2 class="text-sm font-semibold text-neutral-900">Filter Layanan &amp; Tanggal</h2>
                    <form method="GET" action="{{ route('konseling.index') }}" class="mt-4 space-y-4">
                        @if ($selectedKonselorId !== '')
                            <input type="hidden" name="konselor_id" value="{{ $selectedKonselorId }}">
                        @endif

                        <div>
                            <label for="metode" class="mb-1.5 block text-xs font-semibold text-neutral-800">Mode Layanan</label>
                            <select
                                id="metode"
                                name="metode"
                                class="block w-full rounded bg-white px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                            >
                                <option value="">Semua Metode (Online &amp; Offline)</option>
                                @foreach ($metodeOptions as $val => $label)
                                    <option value="{{ $val }}" @selected($selectedMetode === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="tanggal" class="mb-1.5 block text-xs font-semibold text-neutral-800">Tanggal Tertentu</label>
                            <input
                                type="date"
                                id="tanggal"
                                name="tanggal"
                                value="{{ $selectedTanggal }}"
                                min="{{ now()->toDateString() }}"
                                class="block w-full rounded bg-white px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                            />
                        </div>

                        <div class="flex gap-2">
                            <x-button type="submit" variant="secondary" size="sm" class="flex-1">
                                Terapkan Filter
                            </x-button>
                            @if ($selectedKonselorId !== '' || $selectedMetode !== '' || $selectedTanggal !== '')
                                <x-button href="{{ route('konseling.index') }}" variant="ghost" size="sm">
                                    Reset
                                </x-button>
                            @endif
                        </div>
                    </form>
                </x-card>
            </aside>

            {{-- Kolom Kanan: Jadwal Tersedia --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-neutral-900">Jadwal Konseling Tersedia</h2>
                        <p class="text-xs text-neutral-600">
                            Menampilkan slot terbuka yang siap dipesan ({{ $slotTersedia->total() }} slot tersedia).
                        </p>
                    </div>
                </div>

                @if ($slotTersedia->isEmpty())
                    <x-card class="text-center py-12">
                        <p class="text-sm font-semibold text-neutral-900">Belum ada slot jadwal tersedia</p>
                        <p class="mt-1.5 text-xs text-neutral-600 max-w-md mx-auto leading-relaxed">
                            Tidak ditemukan slot kosong yang sesuai dengan filter pilihan Anda saat ini. Coba ubah filter konselor, metode, atau tanggal.
                        </p>
                        @if ($selectedKonselorId !== '' || $selectedMetode !== '' || $selectedTanggal !== '')
                            <div class="mt-4">
                                <x-button href="{{ route('konseling.index') }}" variant="secondary" size="sm">
                                    Tampilkan Semua Slot
                                </x-button>
                            </div>
                        @endif
                    </x-card>
                @else
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($slotTersedia as $jadwal)
                            <div class="flex flex-col justify-between rounded-xl border border-neutral-200/80 bg-white p-5 transition-colors hover:border-brand-600/50">
                                <div class="space-y-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">
                                                {{ $jadwal->tanggal->translatedFormat('l') }}
                                            </p>
                                            <p class="text-base font-bold text-neutral-900">
                                                {{ $jadwal->tanggal->translatedFormat('d M Y') }}
                                            </p>
                                        </div>
                                        <x-badge :variant="$jadwal->metodeBadgeVariant()">
                                            {{ $jadwal->metodeLabel() }}
                                        </x-badge>
                                    </div>

                                    <div class="rounded-lg bg-surface px-3.5 py-2.5 text-xs">
                                        <p class="font-semibold text-neutral-900">{{ $jadwal->rentangWaktuLabel() }}</p>
                                        <p class="mt-1 text-neutral-700">{{ $jadwal->konselor?->nama ?? '-' }}</p>
                                        <p class="text-[11px] text-neutral-600">{{ $jadwal->konselor?->spesialisasi ?? '-' }}</p>
                                    </div>
                                </div>

                                <form method="POST" action="{{ route('konseling.pesan', $jadwal) }}" class="mt-4 pt-3 border-t border-neutral-200/70">
                                    @csrf
                                    <x-button type="submit" variant="primary" size="sm" class="w-full">
                                        Pesan Sesi Ini
                                    </x-button>
                                </form>
                            </div>
                        @endforeach
                    </div>

                    @if ($slotTersedia->hasPages())
                        <div class="pt-2">
                            {{ $slotTersedia->links() }}
                        </div>
                    @endif
                @endif
            </div>

        </div>
    </section>
</div>
@endsection
