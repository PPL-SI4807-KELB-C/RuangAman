@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">

    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-badge :variant="$notifikasiSistem->statusBadgeVariant()">{{ $notifikasiSistem->statusLabel() }}</x-badge>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-neutral-900">{{ $notifikasiSistem->judul }}</h1>
            <p class="mt-1.5 text-xs text-neutral-600">
                oleh {{ $notifikasiSistem->pembuat?->nama_tampilan ?? 'Akun tidak ditemukan' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-5">
            @unless ($notifikasiSistem->sudahTerkirim())
                <form method="POST" action="{{ route('admin.notifikasi-sistem.kirim', $notifikasiSistem) }}">
                    @csrf
                    <x-button type="submit" variant="primary" size="md" class="shrink-0">Kirim Sekarang</x-button>
                </form>
                <x-button href="{{ route('admin.notifikasi-sistem.edit', $notifikasiSistem) }}" variant="secondary" size="md" class="shrink-0">
                    Ubah
                </x-button>
            @endunless
            <x-button href="{{ route('admin.notifikasi-sistem.index') }}" variant="ghost" size="md">
                &larr; Kembali ke Daftar
            </x-button>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8 space-y-6">
            <x-card>
                <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Isi Pesan</p>
                <div class="mt-4 whitespace-pre-line text-sm leading-relaxed text-neutral-700">{{ $notifikasiSistem->pesan }}</div>
            </x-card>

            <x-card header="{{ $notifikasiSistem->sudahTerkirim() ? 'Tarik Notifikasi' : 'Hapus Notifikasi' }}">
                <p class="text-xs leading-relaxed text-neutral-600">
                    @if ($notifikasiSistem->sudahTerkirim())
                        Menarik notifikasi akan menghapusnya dari kotak notifikasi seluruh penerima ({{ $jumlahAktif }} salinan masih tersimpan).
                    @else
                        Notifikasi terjadwal yang dihapus tidak akan dikirim ke penerima.
                    @endif
                </p>
                <button
                    type="button"
                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                        'title' => $notifikasiSistem->sudahTerkirim() ? 'Tarik Notifikasi' : 'Hapus Notifikasi Terjadwal',
                        'message' => $notifikasiSistem->sudahTerkirim()
                            ? 'Notifikasi “' . $notifikasiSistem->judul . '” akan ditarik dari seluruh penerima. Lanjutkan?'
                            : 'Notifikasi terjadwal “' . $notifikasiSistem->judul . '” akan dihapus dan tidak akan dikirim. Lanjutkan?',
                        'action' => route('admin.notifikasi-sistem.destroy', $notifikasiSistem),
                        'method' => 'DELETE',
                        'confirmText' => $notifikasiSistem->sudahTerkirim() ? 'Ya, Tarik Notifikasi' : 'Ya, Hapus',
                        'confirmVariant' => 'danger',
                    ]) }})"
                    class="mt-4 text-xs font-medium text-safety-rose hover:underline"
                >
                    {{ $notifikasiSistem->sudahTerkirim() ? 'Tarik dari semua penerima' : 'Hapus notifikasi terjadwal' }}
                </button>
            </x-card>
        </div>

        <div class="lg:col-span-4 space-y-6">
            <x-card header="Pengiriman">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Target</dt>
                        <dd class="mt-1.5 font-medium text-neutral-800">{{ $notifikasiSistem->targetLabel() }}</dd>
                    </div>
                    @if ($notifikasiSistem->sudahTerkirim())
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Terkirim</dt>
                            <dd class="mt-1.5 font-medium text-neutral-800">{{ $notifikasiSistem->terkirim_at?->translatedFormat('d M Y, H:i') }} WIB</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Penerima</dt>
                            <dd class="mt-1.5 font-medium text-neutral-800">{{ $notifikasiSistem->jumlah_penerima }} pengguna</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Sudah Dibaca</dt>
                            <dd class="mt-1.5 font-medium text-neutral-800">{{ $jumlahDibaca }} dari {{ $jumlahAktif }} salinan</dd>
                        </div>
                    @else
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Jadwal Kirim</dt>
                            <dd class="mt-1.5 font-medium text-neutral-800">
                                {{ $notifikasiSistem->jadwal_kirim ? $notifikasiSistem->jadwal_kirim->translatedFormat('d M Y, H:i').' WIB' : 'Belum dijadwalkan' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Perkiraan Penerima</dt>
                            <dd class="mt-1.5 font-medium text-neutral-800">{{ $perkiraanPenerima }} pengguna aktif</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Dibuat</dt>
                        <dd class="mt-1.5 font-medium text-neutral-800">{{ $notifikasiSistem->created_at->translatedFormat('d M Y, H:i') }} WIB</dd>
                    </div>
                </dl>
            </x-card>
        </div>
    </div>

</div>
@endsection
