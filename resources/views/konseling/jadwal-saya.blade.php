@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full">
    {{-- Hero --}}
    <section class="w-full bg-white pt-14 pb-10 sm:pt-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-8 space-y-3">
                <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">
                    Layanan Konseling RuangAman
                </p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-neutral-900 tracking-tight leading-[1.15]">
                    Jadwal Konseling Saya
                </h1>
                <p class="mt-3 text-sm text-neutral-600 leading-relaxed max-w-xl">
                    Pantau janji konseling yang telah Anda pesan, akses tautan pertemuan atau lokasi tatap muka, atau batalkan jadwal sebelum sesi dimulai.
                </p>
            </div>

            <div class="lg:col-span-4 lg:pt-9">
                <x-button href="{{ route('konseling.index') }}" variant="primary" size="md" class="w-full">
                    Pesan Jadwal Konseling Baru
                </x-button>
            </div>
        </div>
    </section>

    {{-- Daftar Jadwal Pelapor --}}
    <section class="w-full bg-surface border-t border-neutral-200/70 py-14 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 space-y-6">

            <x-card>
                <form method="GET" action="{{ route('konseling.jadwal-saya') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="sm:w-64">
                        <label for="status" class="sr-only">Filter Status</label>
                        <select
                            id="status"
                            name="status"
                            class="block w-full rounded bg-white px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                        >
                            <option value="">Semua Status</option>
                            @foreach ($statusOptions as $val => $label)
                                @if ($val !== \App\Models\JadwalKonseling::STATUS_TERSEDIA)
                                    <option value="{{ $val }}" @selected($selectedStatus === $val)>{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <x-button type="submit" variant="secondary" size="sm">Filter</x-button>
                        @if ($selectedStatus !== '')
                            <x-button href="{{ route('konseling.jadwal-saya') }}" variant="ghost" size="sm">Reset</x-button>
                        @endif
                    </div>
                </form>
            </x-card>

            @if ($jadwalList->isEmpty())
                <div class="rounded-xl border border-dashed border-neutral-300 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-neutral-900">Belum ada jadwal konseling yang Anda pesan</p>
                    <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed">
                        Anda dapat memilih konselor dan jadwal sesi online maupun offline kapan saja.
                    </p>
                    <a href="{{ route('konseling.index') }}" class="mt-4 inline-flex text-xs font-medium text-brand-700 hover:underline">
                        Lihat jadwal tersedia &rarr;
                    </a>
                </div>
            @else
                <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-neutral-600">
                            <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                                <tr>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Konselor</th>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Tanggal &amp; Jam</th>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Metode &amp; Tautan/Lokasi</th>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Status</th>
                                    <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200/70">
                                @foreach ($jadwalList as $jadwal)
                                    <tr class="transition-colors hover:bg-surface/70">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-neutral-900">{{ $jadwal->konselor?->nama ?? '-' }}</div>
                                            <div class="mt-0.5 text-xs text-neutral-600">{{ $jadwal->konselor?->spesialisasi ?? '-' }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-xs">
                                            <div class="font-semibold text-neutral-900">{{ $jadwal->tanggal->translatedFormat('d M Y') }}</div>
                                            <div class="mt-0.5 text-neutral-600">{{ $jadwal->rentangWaktuLabel() }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <x-badge :variant="$jadwal->metodeBadgeVariant()">
                                                {{ $jadwal->metodeLabel() }}
                                            </x-badge>
                                            <div class="mt-1.5 break-all text-neutral-800">
                                                @if ($jadwal->lokasi_atau_tautan)
                                                    {{ $jadwal->metode === \App\Models\JadwalKonseling::METODE_ONLINE ? 'Tautan: ' : 'Lokasi: ' }}{{ $jadwal->lokasi_atau_tautan }}
                                                @else
                                                    <span class="text-neutral-500">Lokasi/tautan akan dilengkapi konselor sebelum sesi dimulai.</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <x-badge :variant="$jadwal->statusBadgeVariant()">
                                                {{ $jadwal->statusLabel() }}
                                            </x-badge>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right">
                                            @if ($jadwal->bisaDibatalkanPelapor())
                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                                                        'title' => 'Batalkan Jadwal Konseling',
                                                        'message' => 'Batalkan pemesanan konseling dengan ' . ($jadwal->konselor?->nama ?? 'konselor') . ' pada ' . $jadwal->tanggal->translatedFormat('d M Y') . ' (' . $jadwal->rentangWaktuLabel() . ')? Slot akan kembali terbuka untuk pengguna lain.',
                                                        'action' => route('konseling.batalkan', $jadwal),
                                                        'method' => 'PATCH',
                                                        'confirmText' => 'Ya, Batalkan Jadwal',
                                                        'confirmVariant' => 'danger',
                                                    ]) }})"
                                                    class="inline-flex items-center justify-center rounded border border-neutral-300/70 bg-white px-4 py-2 text-xs font-medium text-safety-rose transition-colors hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-400"
                                                >
                                                    Batalkan
                                                </button>
                                            @else
                                                <span class="text-xs text-neutral-500">&mdash;</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($jadwalList->hasPages())
                        <div class="border-t border-neutral-200/70 px-6 py-4">
                            {{ $jadwalList->links() }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
