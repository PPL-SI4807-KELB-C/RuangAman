@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Manajemen Sesi Konseling</h1>
            <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed max-w-2xl">
                Catat dan kelola riwayat pelaksanaan sesi, catatan pendampingan, serta rekomendasi tindak lanjut konseling.
            </p>
        </div>
        <x-button href="{{ route('sesi-konseling.create') }}" variant="primary" size="md" class="shrink-0">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Catat Sesi Baru</span>
        </x-button>
    </div>

    <x-card>
        <form method="GET" action="{{ route('sesi-konseling.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="{{ $isAdmin ? 'md:col-span-6' : 'md:col-span-10' }}">
                <label for="search" class="sr-only">Cari catatan sesi</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari isi catatan, rekomendasi hasil, atau nama konselor..."
                    class="block w-full rounded bg-white px-3.5 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                />
            </div>

            @if ($isAdmin)
                <div class="md:col-span-4">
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
            @endif

            <div class="flex gap-2 md:col-span-2">
                <x-button type="submit" variant="secondary" size="sm" class="flex-1">Filter</x-button>
                @if ($search !== '' || $selectedKonselorId !== '')
                    <x-button href="{{ route('sesi-konseling.index') }}" variant="ghost" size="sm">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-600">
                <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 font-medium">Jadwal &amp; Konselor</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Pelapor (Alias)</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Ringkasan Catatan &amp; Hasil</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70">
                    @forelse ($sesiList as $item)
                        <tr class="transition-colors hover:bg-surface/70">
                            <td class="whitespace-nowrap px-6 py-4 text-xs">
                                <a href="{{ route('sesi-konseling.show', $item->sesi_id) }}" class="font-semibold text-neutral-900 hover:underline">
                                    {{ \Illuminate\Support\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}
                                </a>
                                <div class="mt-0.5 text-[11px] text-neutral-600">
                                    {{ substr((string) $item->waktu_mulai, 0, 5) }}&ndash;{{ substr((string) $item->waktu_selesai, 0, 5) }} WIB
                                    &bull; {{ ucfirst((string) $item->metode) }}
                                </div>
                                <div class="mt-0.5 text-[11px] font-medium text-neutral-700">{{ $item->nama_konselor }}</div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs">
                                <span class="font-medium text-neutral-900">
                                    {{ $item->alias_pelapor ?: ($item->nama_tampilan_pelapor ?? 'Tanpa pemesan') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                <p class="line-clamp-2 font-medium text-neutral-900">{{ $item->catatan }}</p>
                                <p class="mt-1 line-clamp-1 text-[11px] text-neutral-600">Hasil: {{ $item->hasil }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs font-medium">
                                    <a href="{{ route('sesi-konseling.show', $item->sesi_id) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">Detail</a>
                                    <a href="{{ route('sesi-konseling.edit', $item->sesi_id) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">Ubah</a>
                                    <button
                                        type="button"
                                        @click="$dispatch('open-confirm-modal', {{ Js::from([
                                            'title' => 'Hapus Catatan Sesi',
                                            'message' => 'Apakah Anda yakin ingin menghapus permanen catatan sesi konseling ini?',
                                            'action' => route('sesi-konseling.destroy', $item->sesi_id),
                                            'method' => 'DELETE',
                                            'confirmText' => 'Ya, Hapus',
                                            'confirmVariant' => 'danger',
                                        ]) }})"
                                        class="text-safety-rose hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-neutral-600">
                                Belum ada catatan sesi konseling yang tersimpan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sesiList->hasPages())
            <div class="border-t border-neutral-200/70 bg-surface/40 px-6 py-4">
                {{ $sesiList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
