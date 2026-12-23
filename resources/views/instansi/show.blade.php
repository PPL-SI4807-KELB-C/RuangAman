@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full" x-data="{
    deleteModalOpen: false,
    deleteActionUrl: '{{ route('instansi.destroy', $instansi) }}',
    deleteInstansiName: @js($instansi->nama_instansi),
    openDeleteModal() {
        this.deleteModalOpen = true;
    },
    closeDeleteModal() {
        this.deleteModalOpen = false;
    }
}">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10">
        {{-- Back Link --}}
        <div class="mb-5">
            <a href="{{ route('instansi.index') }}" class="text-xs text-neutral-600 hover:text-neutral-900 font-normal transition inline-flex items-center gap-1.5">
                <span aria-hidden="true">←</span>
                <span>Kembali ke daftar instansi</span>
            </a>
        </div>

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">
                    {{ $instansi->nama_instansi }}
                </h1>
                <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-neutral-600">
                    Detail instansi bantuan
                </p>
            </div>
            <div class="flex items-center gap-3 pt-1">
                <a href="{{ route('instansi.edit', $instansi) }}"
                   class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                    Ubah instansi
                </a>
                <button type="button"
                        @click="openDeleteModal()"
                        class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-safety-rose hover:bg-red-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                    Hapus
                </button>
            </div>
        </div>

        {{-- Two Column Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Main Content Column --}}
            <div class="lg:col-span-8">
                {{-- Alamat --}}
                <div>
                    <div class="text-xs font-medium text-neutral-600 tracking-wide uppercase">
                        ALAMAT
                    </div>
                    <div class="text-base text-neutral-900 font-normal mt-2 leading-relaxed">
                        {{ $instansi->alamat }}
                    </div>
                </div>

                <div class="w-full h-px bg-neutral-200 my-6"></div>

                {{-- Deskripsi --}}
                <div>
                    <div class="text-xs font-medium text-neutral-600 tracking-wide uppercase">
                        DESKRIPSI
                    </div>
                    <div class="text-base text-neutral-900 font-normal mt-2 leading-relaxed whitespace-pre-line">{{ $instansi->deskripsi }}</div>
                </div>

                <div class="w-full h-px bg-neutral-200 my-6"></div>

                {{-- Situs Web --}}
                <div>
                    <div class="text-xs font-medium text-neutral-600 tracking-wide uppercase">
                        SITUS WEB
                    </div>
                    @if($instansi->website)
                        <div class="mt-2">
                            <a href="{{ $instansi->website }}" target="_blank" rel="noopener noreferrer" class="text-base text-neutral-900 hover:underline inline-flex items-center gap-1.5 font-normal break-all">
                                <span>{{ $instansi->website }}</span>
                                <span aria-hidden="true">↗</span>
                                <span class="sr-only">(tab baru)</span>
                            </a>
                            <p class="text-xs text-neutral-600 mt-1">
                                Membuka situs instansi di tab baru.
                            </p>
                        </div>
                    @else
                        <div class="text-sm text-neutral-600 mt-2">—</div>
                    @endif
                </div>

                <div class="w-full h-px bg-neutral-200 my-6"></div>

                {{-- Meta Info Row --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-neutral-600">
                    <div>
                        ID instansi: INS-{{ str_pad($instansi->instansi_id, 3, '0', STR_PAD_LEFT) }}
                    </div>
                    <div>
                        Dibuat: {{ $instansi->created_at ? $instansi->created_at->translatedFormat('d F Y') : '-' }}
                    </div>
                </div>
                <div class="text-xs text-neutral-600 mt-2">
                    Terakhir diperbarui: {{ $instansi->updated_at ? $instansi->updated_at->translatedFormat('d F Y, H.i') . ' WIB' : '-' }}
                </div>

                {{-- Tautan Cepat ke Manajemen Layanan & Kontak (PBI-08) --}}
                @if (Route::has('instansi.layanan.index'))
                    <div class="w-full h-px bg-neutral-200 my-6"></div>
                    <div class="rounded-xl bg-surface p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="text-sm font-medium text-neutral-900">Layanan & kontak bantuan</div>
                            <p class="text-xs text-neutral-600 mt-0.5">
                                {{ $instansi->layananBantuan->count() }} layanan · {{ $instansi->kontakBantuan->count() }} kontak terdaftar pada instansi ini.
                            </p>
                        </div>
                        <a href="{{ route('instansi.layanan.index', $instansi) }}"
                           class="inline-flex items-center justify-center bg-white hover:bg-white border border-neutral-200 text-neutral-900 text-xs font-medium rounded px-4 py-2.5 transition whitespace-nowrap">
                            Kelola layanan &amp; kontak →
                        </a>
                    </div>
                @endif
            </div>

            {{-- Sidebar Column --}}
            <div class="lg:col-span-4 lg:pl-4">
                <div class="bg-surface rounded-xl p-6 text-neutral-900">
                    <h2 class="text-lg font-bold tracking-tight leading-snug">
                        Status instansi
                    </h2>
                    <div class="mt-3">
                        @if($instansi->status === 'aktif')
                            <span class="inline-flex items-center px-3 py-1 rounded bg-brand-50 text-brand-700 text-xs font-medium">
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded bg-surface border border-neutral-200 text-neutral-600 text-xs font-medium">
                                Nonaktif
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-neutral-600 mt-1.5 leading-relaxed">
                        @if($instansi->status === 'aktif')
                            Instansi ini tampil di direktori publik dan dapat dilihat tanpa login.
                        @else
                            Instansi ini hanya terlihat oleh admin dan disembunyikan dari direktori publik.
                        @endif
                    </p>
                </div>

                <p class="text-xs text-neutral-600 mt-4 px-1">
                    Data contoh · Informasi instansi bersifat fiktif.
                </p>
            </div>
        </div>
    </div>

    @include('instansi._delete-modal')
</div>
@endsection
