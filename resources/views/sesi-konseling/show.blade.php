@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="brand">Sesi #{{ $sesi->sesi_id }}</x-badge>
                @if ($jadwalInfo)
                    <x-badge :variant="$jadwalInfo->metode === 'online' ? 'info' : 'slate'">
                        {{ ucfirst((string) $jadwalInfo->metode) }}
                    </x-badge>
                @endif
            </div>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-neutral-900">Detail Catatan Sesi Konseling</h1>
            @if ($jadwalInfo)
                <p class="mt-1 text-xs text-neutral-600">
                    {{ \Illuminate\Support\Carbon::parse($jadwalInfo->tanggal)->translatedFormat('d M Y') }}
                    &bull; {{ substr((string) $jadwalInfo->waktu_mulai, 0, 5) }}&ndash;{{ substr((string) $jadwalInfo->waktu_selesai, 0, 5) }} WIB
                    &bull; {{ $jadwalInfo->nama_konselor }}
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-button href="{{ route('sesi-konseling.edit', $sesi) }}" variant="secondary" size="sm">
                Ubah Catatan
            </x-button>
            <button
                type="button"
                @click="$dispatch('open-confirm-modal', {{ Js::from([
                    'title' => 'Hapus Catatan Sesi',
                    'message' => 'Apakah Anda yakin ingin menghapus permanen catatan sesi konseling ini?',
                    'action' => route('sesi-konseling.destroy', $sesi),
                    'method' => 'DELETE',
                    'confirmText' => 'Ya, Hapus Permanen',
                    'confirmVariant' => 'danger',
                ]) }})"
                class="text-xs font-medium text-safety-rose hover:underline"
            >
                Hapus Catatan
            </button>
            <x-button href="{{ route('sesi-konseling.index') }}" variant="ghost" size="sm">
                &larr; Kembali
            </x-button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card>
                <h2 class="text-sm font-semibold text-neutral-900 mb-3">Catatan Pelaksanaan Sesi</h2>
                <p class="whitespace-pre-line text-xs leading-relaxed text-neutral-800">{{ $sesi->catatan }}</p>
            </x-card>

            <x-card>
                <h2 class="text-sm font-semibold text-neutral-900 mb-3">Rekomendasi &amp; Hasil Tindak Lanjut</h2>
                <p class="whitespace-pre-line text-xs leading-relaxed text-neutral-800">{{ $sesi->hasil }}</p>
            </x-card>
        </div>

        <x-card>
            <h2 class="text-sm font-semibold text-neutral-900 mb-4">Informasi Kasus, Konselor &amp; Jadwal</h2>
            <dl class="space-y-3 text-xs">
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Laporan Kasus</dt>
                    <dd class="mt-1 font-semibold text-neutral-900">
                        {{ $sesi->laporanKasus?->kode_laporan ?? '-' }}
                    </dd>
                    <dd class="text-[11px] text-neutral-600">{{ $sesi->laporanKasus?->judul ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Konselor</dt>
                    <dd class="mt-1 font-medium text-neutral-900">{{ $sesi->konselor?->nama ?? ($jadwalInfo->nama_konselor ?? '-') }}</dd>
                    <dd class="text-[11px] text-neutral-600">{{ $sesi->konselor?->spesialisasi ?? ($jadwalInfo->spesialisasi_konselor ?? '-') }}</dd>
                </div>
                @if ($jadwalInfo)
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Alias Pelapor</dt>
                        <dd class="mt-1 font-semibold text-neutral-900">
                            {{ $jadwalInfo->alias_pelapor ?: ($jadwalInfo->nama_tampilan_pelapor ?? 'Tanpa pemesan') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Waktu Jadwal</dt>
                        <dd class="mt-1 text-neutral-800">
                            {{ \Illuminate\Support\Carbon::parse($jadwalInfo->tanggal)->translatedFormat('l, d F Y') }}<br>
                            {{ substr((string) $jadwalInfo->waktu_mulai, 0, 5) }}&ndash;{{ substr((string) $jadwalInfo->waktu_selesai, 0, 5) }} WIB
                        </dd>
                    </div>
                @else
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Jadwal Konseling</dt>
                        <dd class="mt-1 text-neutral-600">Dicatat tanpa tautan jadwal konseling.</dd>
                    </div>
                @endif
            </dl>
            <p class="mt-4 text-[11px] text-neutral-600">
                Email dan identitas asli pelapor disembunyikan sesuai kebijakan privasi RuangAman.
            </p>
        </x-card>
    </div>
</div>
@endsection
