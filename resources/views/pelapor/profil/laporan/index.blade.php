@extends('layouts.app')

@section('title', 'Riwayat Laporan Kasus - RuangAman')

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 py-10">
    {{-- Header Halaman --}}
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Riwayat Laporan Kasus</h1>
            <p class="mt-1 text-sm text-neutral-600">
                Pantau status penanganan dan kelola laporan yang masih berstatus Pending.
            </p>
        </div>

        <a href="{{ route('laporan.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            <span class="text-base leading-none">+</span> Buat Laporan Baru
        </a>
    </div>

    {{-- Tabel Riwayat Laporan --}}
    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                    <tr>
                        <th scope="col" class="px-6 py-4">Kode Pelacakan</th>
                        <th scope="col" class="px-6 py-4">Kategori</th>
                        <th scope="col" class="px-6 py-4">Urgensi</th>
                        <th scope="col" class="px-6 py-4">Mode</th>
                        <th scope="col" class="px-6 py-4">Status</th>
                        <th scope="col" class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 bg-white">
                    @forelse ($laporans as $laporan)
                        @php
                            $statusName = $laporan->status->nama_status ?? 'Pending';
                            $isPending = strtolower($statusName) === 'pending';
                        @endphp
                        <tr class="transition hover:bg-neutral-50/80">
                            <td class="whitespace-nowrap px-6 py-4 font-mono font-semibold text-brand-700">
                                <a href="{{ route('laporan.show', $laporan) }}" class="hover:underline">
                                    {{ $laporan->kode_laporan }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-neutral-700">
                                {{ $laporan->kategori_kekerasan }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 capitalize text-neutral-700">
                                {{ $laporan->tingkat_urgensi }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($laporan->mode_anonim)
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">
                                        Anonim
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-600">
                                        Teridentifikasi
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $isPending ? 'bg-amber-100 text-amber-800' : 'bg-brand-100 text-brand-800' }}">
                                    {{ $statusName }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right font-medium">
                                <div class="flex items-center justify-end gap-4">
                                    <a href="{{ route('laporan.show', $laporan) }}"
                                       class="rounded-sm text-xs font-medium text-neutral-700 transition-colors hover:text-neutral-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                                        Detail
                                    </a>

                                    @if ($isPending)
                                        <a href="{{ route('laporan.edit', $laporan) }}"
                                           class="rounded-sm text-xs font-medium text-neutral-700 transition-colors hover:text-neutral-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                                            Edit
                                        </a>

                                        <form method="POST"
                                              action="{{ route('laporan.destroy', $laporan) }}"
                                              onsubmit="return confirm('Tarik laporan ini? Laporan tidak akan ditinjau dan hilang dari daftar Laporan saya.');"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-sm text-xs font-medium text-safety-rose transition-colors hover:text-safety-alert hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                                                Tarik laporan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-neutral-700">Belum ada laporan kasus yang dibuat.</p>
                                <p class="mt-1 text-xs text-neutral-500">Klik tombol "+ Buat Laporan Baru" untuk mulai melaporkan kejadian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($laporans->hasPages())
            <div class="border-t border-neutral-200 bg-neutral-50 px-6 py-3">
                {{ $laporans->links() }}
            </div>
        @endif
    </div>
</div>
@endsection