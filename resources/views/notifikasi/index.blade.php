@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $iconDefault = \App\Models\Notifikasi::IKON_DEFAULT;
    $tabs = [
        'semua' => 'Semua',
        'belum-dibaca' => 'Belum Dibaca',
        'dibaca' => 'Sudah Dibaca',
    ];
@endphp

{{-- Angka ringkasan ikut berubah saat notifikasi dibaca di tempat (event notifikasi-jumlah) --}}
<div class="mx-auto max-w-5xl px-4 sm:px-6 py-10 space-y-6" x-data="{ belum: {{ $jumlahBelumDibaca }}, total: {{ $jumlahBelumDibaca + $jumlahSudahDibaca }} }" @notifikasi-jumlah.window="belum = $event.detail.jumlah">
    {{-- Header Halaman --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Notifikasi Saya</h1>
            <p class="mt-1 text-sm text-neutral-600">
                Pemberitahuan dari sistem RuangAman untuk akun Anda, seperti informasi layanan dari Admin Kasus.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($jumlahBelumDibaca > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}" x-show="belum > 0">
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="primary" size="md">Tandai Semua Dibaca</x-button>
                </form>
            @endif

            @if ($jumlahSudahDibaca > 0)
                <x-button
                    variant="outline-danger"
                    size="md"
                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                        'title' => 'Hapus Notifikasi yang Sudah Dibaca',
                        'message' => 'Apakah Anda yakin ingin menghapus ' . $jumlahSudahDibaca . ' notifikasi yang sudah dibaca? Tindakan ini tidak dapat dibatalkan.',
                        'action' => route('notifikasi.hapus-dibaca'),
                        'method' => 'DELETE',
                        'confirmText' => 'Ya, Hapus',
                        'confirmVariant' => 'danger',
                    ]) }})"
                >
                    Hapus yang Sudah Dibaca
                </x-button>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Total</p>
            <p class="mt-1 text-2xl font-bold text-neutral-900">{{ $jumlahBelumDibaca + $jumlahSudahDibaca }}</p>
        </div>
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Belum Dibaca</p>
            <p class="mt-1 text-2xl font-bold text-brand-700" x-text="belum">{{ $jumlahBelumDibaca }}</p>
        </div>
        <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Sudah Dibaca</p>
            <p class="mt-1 text-2xl font-bold text-neutral-700" x-text="total - belum">{{ $jumlahSudahDibaca }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <nav class="inline-flex rounded-xl border border-neutral-200 bg-white p-1 shadow-sm" aria-label="Filter status baca">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('notifikasi.index', array_filter(['status' => $key === 'semua' ? null : $key, 'tipe' => $tipe])) }}"
                   class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ $status === $key ? 'bg-brand-600 text-white shadow-sm' : 'text-neutral-600 hover:bg-neutral-100' }}"
                   @if ($status === $key) aria-current="page" @endif>
                    {{ $label }}
                    @if ($key === 'belum-dibaca' && $jumlahBelumDibaca > 0)
                        <span class="ml-1 rounded-full px-1.5 text-xs {{ $status === $key ? 'bg-white/20' : 'bg-brand-100 text-brand-800' }}" x-show="belum > 0" x-text="belum">{{ $jumlahBelumDibaca }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('notifikasi.index') }}" class="flex items-center gap-2">
            @if ($status !== 'semua')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <label for="filter-tipe" class="sr-only">Filter jenis notifikasi</label>
            <select id="filter-tipe" name="tipe" onchange="this.form.submit()"
                    class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                <option value="">Semua Jenis</option>
                @foreach ($daftarTipe as $value => $label)
                    <option value="{{ $value }}" @selected($tipe === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><x-button type="submit" variant="secondary" size="sm">Terapkan</x-button></noscript>
        </form>
    </div>

    {{-- Daftar Notifikasi --}}
    <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm">
        <ul class="divide-y divide-neutral-100" role="list">
            @forelse ($notifikasiList as $notifikasi)
                @php $belum = ! $notifikasi->sudahDibaca(); @endphp
                {{-- Klik judul membuka isi pesan di tempat (otomatis ditandai dibaca), tanpa pindah halaman --}}
                <li x-data="itemNotifikasi({{ Js::from([
                        'dibaca' => ! $belum,
                        'urlBaca' => route('notifikasi.baca', $notifikasi),
                        'urlBelumDibaca' => route('notifikasi.belum-dibaca', $notifikasi),
                    ]) }})"
                    class="flex flex-col gap-3 px-5 py-4 transition hover:bg-neutral-50/80 sm:flex-row sm:items-start sm:justify-between"
                    :class="dibaca ? '' : 'bg-brand-50/40'">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                             :class="dibaca ? 'bg-neutral-100 text-neutral-500' : 'bg-brand-100 text-brand-700'">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $notifikasi->ikonTipe() }}" />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span x-show="!dibaca" @if (! $belum) x-cloak @endif class="h-2 w-2 shrink-0 rounded-full bg-brand-600" aria-hidden="true"></span>
                                <span x-show="!dibaca" @if (! $belum) x-cloak @endif class="sr-only">Belum dibaca:</span>
                                <a href="{{ route('notifikasi.show', $notifikasi) }}"
                                   @click.prevent="bukaItem()"
                                   :aria-expanded="luas.toString()"
                                   class="text-left text-sm hover:text-brand-700 hover:underline"
                                   :class="dibaca ? 'font-medium text-neutral-700' : 'font-semibold text-neutral-900'">
                                    {{ $notifikasi->judul }}
                                </a>
                                <x-badge variant="{{ $belum ? 'brand' : 'slate' }}">{{ $notifikasi->labelTipe() }}</x-badge>
                            </div>
                            <p class="mt-1 whitespace-pre-line text-sm text-neutral-600" :class="luas ? '' : 'line-clamp-2'">{{ $notifikasi->pesan }}</p>
                            <button type="button" @click="bukaItem()" x-cloak x-show="true"
                                    class="mt-1 text-xs font-medium text-brand-700 hover:underline"
                                    x-text="luas ? 'Tutup pesan' : 'Baca selengkapnya'"></button>
                            <p class="mt-1 text-xs text-neutral-400">
                                <time datetime="{{ $notifikasi->created_at?->toIso8601String() }}">
                                    {{ $notifikasi->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                </time>
                                &bull; {{ $notifikasi->created_at?->diffForHumans() }}
                            </p>
                            <p x-show="galat" x-cloak x-text="galat" class="mt-1 text-xs text-safety-rose" role="alert"></p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2 sm:pl-4">
                        <form method="POST" action="{{ route('notifikasi.baca', $notifikasi) }}" x-show="!dibaca" @if (! $belum) x-cloak @endif @submit.prevent="tandai(true)">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 shadow-sm hover:bg-neutral-50">
                                Tandai Dibaca
                            </button>
                        </form>
                        <form method="POST" action="{{ route('notifikasi.belum-dibaca', $notifikasi) }}" x-show="dibaca" @if ($belum) x-cloak @endif @submit.prevent="tandai(false)">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex items-center rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 shadow-sm hover:bg-neutral-50">
                                Tandai Belum Dibaca
                            </button>
                        </form>

                        <button
                            type="button"
                            @click="$dispatch('open-confirm-modal', {{ Js::from([
                                'title' => 'Hapus Notifikasi',
                                'message' => 'Apakah Anda yakin ingin menghapus notifikasi "' . $notifikasi->judul . '"?',
                                'action' => route('notifikasi.destroy', $notifikasi),
                                'method' => 'DELETE',
                                'confirmText' => 'Ya, Hapus',
                                'confirmVariant' => 'danger',
                            ]) }})"
                            class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-safety-rose hover:bg-red-100"
                        >
                            Hapus
                        </button>
                    </div>
                </li>
            @empty
                <li class="px-6 py-12 text-center">
                    <svg class="mx-auto h-10 w-10 text-neutral-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $iconDefault }}" />
                    </svg>
                    <p class="mt-3 text-sm font-medium text-neutral-700">
                        @if ($status === 'belum-dibaca')
                            Tidak ada notifikasi yang belum dibaca.
                        @elseif ($status === 'dibaca')
                            Belum ada notifikasi yang sudah dibaca.
                        @else
                            Belum ada notifikasi.
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-neutral-500">Notifikasi akan muncul di sini saat Admin Kasus mengirimkan pemberitahuan untuk Anda.</p>
                </li>
            @endforelse
        </ul>

        @if ($notifikasiList->hasPages())
            <div class="border-t border-neutral-200 bg-neutral-50 px-6 py-3">
                {{ $notifikasiList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
