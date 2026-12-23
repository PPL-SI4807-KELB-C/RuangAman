@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :variant="$jadwal->statusBadgeVariant()">{{ $jadwal->statusLabel() }}</x-badge>
                <x-badge :variant="$jadwal->metodeBadgeVariant()">{{ $jadwal->metodeLabel() }}</x-badge>
            </div>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-neutral-900">
                Jadwal {{ $jadwal->tanggal->translatedFormat('d M Y') }} &bull; {{ $jadwal->rentangWaktuLabel() }}
            </h1>
            <p class="mt-1 text-xs text-neutral-600">
                Konselor: {{ $jadwal->konselor?->nama ?? '-' }} ({{ $jadwal->konselor?->spesialisasi ?? '-' }})
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if ($jadwal->status !== \App\Models\JadwalKonseling::STATUS_SELESAI)
                <x-button href="{{ route('admin.jadwal-konseling.edit', $jadwal) }}" variant="secondary" size="sm">
                    Ubah Slot
                </x-button>
            @endif

            @if ($jadwal->bisaDiselesaikan())
                <button
                    type="button"
                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                        'title' => 'Tandai Jadwal Selesai',
                        'message' => 'Tandai jadwal sesi konseling tanggal ' . $jadwal->tanggal->translatedFormat('d M Y') . ' sebagai Selesai?',
                        'action' => route('admin.jadwal-konseling.selesai', $jadwal),
                        'method' => 'PATCH',
                        'confirmText' => 'Ya, Tandai Selesai',
                        'confirmVariant' => 'primary',
                    ]) }})"
                    class="inline-flex items-center justify-center rounded bg-brand-600 px-4 py-2 text-xs font-medium text-white transition-colors hover:bg-brand-700"
                >
                    Tandai Selesai
                </button>
            @endif

            @if ($jadwal->bisaDibatalkanPetugas() && ! $hasSesi)
                <button
                    type="button"
                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                        'title' => 'Batalkan Slot Jadwal',
                        'message' => 'Apakah Anda yakin ingin membatalkan slot jadwal ini? Slot tidak lagi tersedia untuk pemesanan.',
                        'action' => route('admin.jadwal-konseling.batalkan', $jadwal),
                        'method' => 'PATCH',
                        'confirmText' => 'Ya, Batalkan Slot',
                        'confirmVariant' => 'danger',
                    ]) }})"
                    class="inline-flex items-center justify-center rounded border border-neutral-300/70 bg-white px-4 py-2 text-xs font-medium text-safety-rose transition-colors hover:bg-red-50"
                >
                    Batalkan Slot
                </button>
            @endif

            @if ($jadwal->bisaDihapusPermanen())
                <button
                    type="button"
                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                        'title' => 'Hapus Permanen Slot Jadwal',
                        'message' => 'Apakah Anda yakin ingin menghapus permanen slot jadwal ini?',
                        'action' => route('admin.jadwal-konseling.destroy', $jadwal),
                        'method' => 'DELETE',
                        'confirmText' => 'Ya, Hapus Permanen',
                        'confirmVariant' => 'danger',
                    ]) }})"
                    class="text-xs font-medium text-safety-rose hover:underline"
                >
                    Hapus Permanen
                </button>
            @endif

            <x-button href="{{ route('admin.jadwal-konseling.index') }}" variant="ghost" size="sm">
                &larr; Kembali
            </x-button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <h2 class="text-sm font-semibold text-neutral-900 mb-4">Rincian Slot Jadwal</h2>
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-xs">
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Tanggal</dt>
                    <dd class="mt-1 font-medium text-neutral-900">{{ $jadwal->tanggal->translatedFormat('l, d F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Rentang Waktu</dt>
                    <dd class="mt-1 font-medium text-neutral-900">{{ $jadwal->rentangWaktuLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Metode Layanan</dt>
                    <dd class="mt-1">
                        <x-badge :variant="$jadwal->metodeBadgeVariant()">{{ $jadwal->metodeLabel() }}</x-badge>
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Status Slot</dt>
                    <dd class="mt-1">
                        <x-badge :variant="$jadwal->statusBadgeVariant()">{{ $jadwal->statusLabel() }}</x-badge>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">
                        {{ $jadwal->metode === \App\Models\JadwalKonseling::METODE_ONLINE ? 'Tautan Video Conference' : 'Lokasi Tatap Muka' }}
                    </dt>
                    <dd class="mt-1 break-all text-neutral-800">
                        {{ $jadwal->lokasi_atau_tautan ?: 'Belum dicantumkan (dapat dilengkapi melalui menu Ubah Slot).' }}
                    </dd>
                </div>
            </dl>
        </x-card>

        <div class="space-y-6">
            <x-card>
                <h2 class="text-sm font-semibold text-neutral-900 mb-4">Konselor Pendamping</h2>
                <dl class="space-y-3 text-xs">
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Nama</dt>
                        <dd class="mt-1 font-medium text-neutral-900">{{ $jadwal->konselor?->nama ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Spesialisasi</dt>
                        <dd class="mt-1 text-neutral-700">{{ $jadwal->konselor?->spesialisasi ?? '-' }}</dd>
                    </div>
                    @if ($jadwal->konselor)
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Status Konselor</dt>
                            <dd class="mt-1">
                                <x-badge :variant="$jadwal->konselor->statusBadgeVariant()">{{ $jadwal->konselor->statusLabel() }}</x-badge>
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            <x-card>
                <h2 class="text-sm font-semibold text-neutral-900 mb-3">Informasi Pemesan</h2>
                @if ($jadwal->user_id)
                    <dl class="space-y-3 text-xs">
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Alias Pelapor</dt>
                            <dd class="mt-1 font-semibold text-neutral-900">{{ $jadwal->namaPemesan() }}</dd>
                        </div>
                        <p class="text-[11px] text-neutral-600">
                            Email dan identitas asli pelapor disembunyikan sesuai kebijakan privasi RuangAman.
                        </p>
                    </dl>
                @else
                    <p class="text-xs text-neutral-600">Slot ini belum dipesan oleh pelapor.</p>
                @endif
            </x-card>
        </div>
    </div>
</div>
@endsection
