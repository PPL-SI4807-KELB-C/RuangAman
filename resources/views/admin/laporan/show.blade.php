@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-4xl px-4 sm:px-6 py-10 space-y-6">
    <div>
        <a href="{{ route('admin.penanganan-kasus.index') }}" class="inline-flex items-center gap-1.5 text-xs text-neutral-600 transition-colors hover:text-neutral-900">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke daftar</span>
        </a>
        <div class="mt-5 flex flex-wrap items-center gap-3">
            <h1 class="break-words text-2xl font-extrabold tracking-tight text-neutral-900">Tinjau laporan {{ $laporan->kode_laporan }}</h1>
            <x-badge :variant="$laporan->statusKasus?->statusBadgeVariant() ?? 'slate'">{{ $laporan->statusKasus?->nama_status ?? 'Tanpa status' }}</x-badge>
        </div>
    </div>

    <x-card>
        <h2 class="break-words text-base font-semibold text-neutral-900">{{ $laporan->judul }}</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs text-neutral-600">Pelapor</dt>
                <dd class="mt-0.5 text-neutral-900">
                    @if ($laporan->mode_anonim)
                        Anonim (alias: {{ $laporan->user?->profilPelapor?->alias ?? 'tidak tersedia' }})
                    @else
                        {{ $laporan->user?->nama_tampilan ?? 'Akun sudah dihapus' }}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs text-neutral-600">Kategori dan urgensi</dt>
                <dd class="mt-0.5 text-neutral-900">{{ $laporan->kategori_kekerasan }}, {{ $laporan->tingkat_urgensi }}</dd>
            </div>
            <div>
                <dt class="text-xs text-neutral-600">Waktu kejadian</dt>
                <dd class="mt-0.5 text-neutral-900">{{ $laporan->waktu_kejadian?->translatedFormat('d F Y, H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-neutral-600">Lokasi kejadian</dt>
                <dd class="mt-0.5 break-words text-neutral-900">{{ $laporan->lokasi_kejadian }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs text-neutral-600">Kronologi</dt>
                <dd class="mt-0.5 whitespace-pre-line break-words leading-relaxed text-neutral-900">{{ $laporan->kronologi }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs text-neutral-600">Lampiran</dt>
                <dd class="mt-0.5 break-words text-neutral-900">{{ $laporan->lampiran->isEmpty() ? 'Tidak ada lampiran' : $laporan->lampiran->pluck('nama_file')->join(', ') }}</dd>
            </div>
        </dl>
    </x-card>

    @include('admin.laporan._keputusan')
</div>
@endsection
