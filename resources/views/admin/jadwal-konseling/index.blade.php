@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Manajemen Jadwal Konseling</h1>
            <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed max-w-2xl">
                Kelola ketersediaan slot sesi konseling online maupun offline untuk seluruh konselor aktif RuangAman.
            </p>
        </div>
        <x-button href="{{ route('admin.jadwal-konseling.create') }}" variant="primary" size="md" class="shrink-0">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Tambah Slot Jadwal</span>
        </x-button>
    </div>

    <!-- Ringkasan Status -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-neutral-200/70 bg-white p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600">Slot Tersedia</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ $ringkasan['tersedia'] }}</p>
            <p class="mt-0.5 text-[11px] text-neutral-600">Siap dipesan oleh pelapor</p>
        </div>
        <div class="rounded-xl border border-neutral-200/70 bg-white p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600">Sedang Dipesan</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ $ringkasan['dipesan'] }}</p>
            <p class="mt-0.5 text-[11px] text-neutral-600">Menunggu pelaksanaan sesi</p>
        </div>
        <div class="rounded-xl border border-neutral-200/70 bg-white p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600">Sesi Selesai</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ $ringkasan['selesai'] }}</p>
            <p class="mt-0.5 text-[11px] text-neutral-600">Telah ditandai selesai</p>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <x-card>
        <form method="GET" action="{{ route('admin.jadwal-konseling.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label for="search" class="sr-only">Cari jadwal</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari konselor, spesialisasi, atau lokasi..."
                    class="block w-full rounded bg-white px-3.5 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                />
            </div>

            <div class="md:col-span-2">
                <label for="konselor_id" class="sr-only">Filter Konselor</label>
                <select
                    id="konselor_id"
                    name="konselor_id"
                    class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                >
                    <option value="">Semua Konselor</option>
                    @foreach ($konselorOptions as $id => $nama)
                        <option value="{{ $id }}" @selected($selectedKonselorId === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="metode" class="sr-only">Filter Metode</label>
                <select
                    id="metode"
                    name="metode"
                    class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                >
                    <option value="">Semua Metode</option>
                    @foreach ($metodeOptions as $val => $label)
                        <option value="{{ $val }}" @selected($selectedMetode === $val)>{{ ucfirst($val) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="sr-only">Filter Status</label>
                <select
                    id="status"
                    name="status"
                    class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                >
                    <option value="">Semua Status</option>
                    @foreach ($statusOptions as $val => $label)
                        <option value="{{ $val }}" @selected($selectedStatus === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2 md:col-span-2">
                <x-button type="submit" variant="secondary" size="sm" class="flex-1">
                    Filter
                </x-button>
                @if ($search !== '' || $selectedKonselorId !== '' || $selectedStatus !== '' || $selectedMetode !== '' || $selectedTanggal !== '')
                    <x-button href="{{ route('admin.jadwal-konseling.index') }}" variant="ghost" size="sm">
                        Reset
                    </x-button>
                @endif
            </div>
        </form>
    </x-card>

    <!-- Daftar Slot Jadwal -->
    <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-600">
                <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 font-medium">Konselor</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Tanggal &amp; Waktu</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Metode &amp; Lokasi</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Pemesan (Alias)</th>
                        <th scope="col" class="px-6 py-3.5 text-center font-medium">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70">
                    @forelse ($jadwalList as $item)
                        <tr class="transition-colors hover:bg-surface/70">
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.jadwal-konseling.show', $item) }}" class="font-semibold text-neutral-900 hover:underline">
                                    {{ $item->konselor?->nama ?? 'Konselor tidak ditemukan' }}
                                </a>
                                <p class="mt-0.5 text-[11px] text-neutral-600">{{ $item->konselor?->spesialisasi ?? '-' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs">
                                <div class="font-semibold text-neutral-900">{{ $item->tanggal->translatedFormat('d M Y') }}</div>
                                <div class="mt-0.5 text-[11px] text-neutral-600">{{ $item->rentangWaktuLabel() }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <x-badge :variant="$item->metodeBadgeVariant()">
                                    {{ $item->metodeLabel() }}
                                </x-badge>
                                <p class="mt-1 max-w-xs truncate text-[11px] text-neutral-600">
                                    {{ $item->lokasi_atau_tautan ?: 'Lokasi/tautan menyusul' }}
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs">
                                @if ($item->user_id)
                                    <span class="font-medium text-neutral-900">{{ $item->namaPemesan() }}</span>
                                @else
                                    <span class="text-neutral-500">Belum dipesan</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-center">
                                <x-badge :variant="$item->statusBadgeVariant()">
                                    {{ $item->statusLabel() }}
                                </x-badge>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs font-medium">
                                    <a href="{{ route('admin.jadwal-konseling.show', $item) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">
                                        Detail
                                    </a>
                                    @if ($item->status !== \App\Models\JadwalKonseling::STATUS_SELESAI)
                                        <a href="{{ route('admin.jadwal-konseling.edit', $item) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">
                                            Ubah
                                        </a>
                                    @endif
                                    @if ($item->bisaDihapusPermanen())
                                        <button
                                            type="button"
                                            @click="$dispatch('open-confirm-modal', {{ Js::from([
                                                'title' => 'Hapus Slot Jadwal',
                                                'message' => 'Hapus permanen slot jadwal konseling tanggal ' . $item->tanggal->translatedFormat('d M Y') . ' (' . $item->rentangWaktuLabel() . ')?',
                                                'action' => route('admin.jadwal-konseling.destroy', $item),
                                                'method' => 'DELETE',
                                                'confirmText' => 'Ya, Hapus Permanen',
                                                'confirmVariant' => 'danger',
                                            ]) }})"
                                            class="text-safety-rose hover:underline"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-neutral-600">
                                Belum ada slot jadwal konseling yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($jadwalList->hasPages())
            <div class="border-t border-neutral-200/70 bg-surface/40 px-6 py-4">
                {{ $jadwalList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
