@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Notifikasi Sistem</h1>
            <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed max-w-2xl">
                Kirim notifikasi manual ke satu pengguna, satu role, atau semua pengguna. Notifikasi terjadwal masih dapat diubah sebelum terkirim; notifikasi terkirim dapat ditarik dari semua penerima.
            </p>
        </div>
        <x-button href="{{ route('admin.notifikasi-sistem.create') }}" variant="primary" size="md" class="shrink-0">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Buat Notifikasi</span>
        </x-button>
    </div>

    {{-- Filter & Pencarian --}}
    <x-card>
        <form method="GET" action="{{ route('admin.notifikasi-sistem.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-8">
                <label for="search" class="sr-only">Cari notifikasi</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-4 w-4 text-neutral-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari judul atau isi pesan..."
                        class="block w-full rounded bg-white py-2.5 pl-9 pr-3 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                    />
                </div>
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

            <div class="flex gap-3 md:col-span-2">
                <x-button type="submit" variant="secondary" size="sm" class="flex-1">Filter</x-button>
                @if ($search !== '' || $selectedStatus !== '')
                    <x-button href="{{ route('admin.notifikasi-sistem.index') }}" variant="ghost" size="sm">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Notifikasi Sistem --}}
    <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-600">
                <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 font-medium">Judul &amp; Pembuat</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Target</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Status</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Waktu Kirim</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Dibaca</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70">
                    @forelse ($notifikasiList as $item)
                        <tr class="transition-colors hover:bg-surface/70">
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.notifikasi-sistem.show', $item) }}" class="font-semibold text-neutral-900 hover:text-brand-700">
                                    {{ $item->judul }}
                                </a>
                                <p class="mt-0.5 text-[11px] text-neutral-600">
                                    oleh {{ $item->pembuat?->nama_tampilan ?? 'Akun tidak ditemukan' }}
                                </p>
                            </td>
                            <td class="px-6 py-4 text-xs text-neutral-800">{{ $item->targetLabel() }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <x-badge :variant="$item->statusBadgeVariant()">{{ $item->statusLabel() }}</x-badge>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-800">
                                @if ($item->sudahTerkirim())
                                    {{ $item->terkirim_at?->translatedFormat('d M Y, H:i') }}
                                @else
                                    {{ $item->jadwal_kirim?->translatedFormat('d M Y, H:i') ?? '-' }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-800">
                                @if ($item->sudahTerkirim())
                                    {{ $item->jumlah_dibaca }} / {{ $item->jumlah_penerima }}
                                @else
                                    <span class="text-neutral-600">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-4 text-xs font-medium">
                                    <a href="{{ route('admin.notifikasi-sistem.show', $item) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">
                                        Detail
                                    </a>
                                    @unless ($item->sudahTerkirim())
                                        <a href="{{ route('admin.notifikasi-sistem.edit', $item) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">
                                            Ubah
                                        </a>
                                    @endunless
                                    <button
                                        type="button"
                                        @click="$dispatch('open-confirm-modal', {{ Js::from($item->sudahTerkirim() ? [
                                            'title' => 'Tarik Notifikasi',
                                            'message' => 'Notifikasi “' . $item->judul . '” akan ditarik dan dihapus dari kotak notifikasi seluruh penerima. Lanjutkan?',
                                            'action' => route('admin.notifikasi-sistem.destroy', $item),
                                            'method' => 'DELETE',
                                            'confirmText' => 'Ya, Tarik Notifikasi',
                                            'confirmVariant' => 'danger',
                                        ] : [
                                            'title' => 'Hapus Notifikasi Terjadwal',
                                            'message' => 'Notifikasi terjadwal “' . $item->judul . '” akan dihapus dan tidak akan dikirim. Lanjutkan?',
                                            'action' => route('admin.notifikasi-sistem.destroy', $item),
                                            'method' => 'DELETE',
                                            'confirmText' => 'Ya, Hapus',
                                            'confirmVariant' => 'danger',
                                        ]) }})"
                                        class="text-safety-rose hover:underline"
                                    >
                                        {{ $item->sudahTerkirim() ? 'Tarik' : 'Hapus' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-xs text-neutral-600">
                                Belum ada notifikasi sistem yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($notifikasiList->hasPages())
            <div class="border-t border-neutral-200/70 px-6 py-4">
                {{ $notifikasiList->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
