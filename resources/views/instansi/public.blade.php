@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10">
        {{-- Breadcrumb --}}
        <div class="text-xs text-neutral-600 mb-2">
            <a href="{{ url('/') }}" class="hover:text-neutral-900">Beranda</a> &nbsp;/&nbsp; <span>Instansi bantuan</span>
        </div>

        {{-- Page Header --}}
        <div class="mb-8">
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-[1.15] text-neutral-900">
                Temukan pilihan bantuan Anda.
            </h1>
            <p class="text-sm text-neutral-600 mt-1.5 leading-relaxed">
                Kenali lembaga pendamping dan pilih dukungan sesuai kebutuhan Anda.<br/>
                Anda dapat menjelajahi direktori ini tanpa masuk ke akun.
            </p>
        </div>

        {{-- Search Bar --}}
        <form method="GET" action="{{ route('instansi.publik') }}" class="flex flex-col sm:flex-row items-stretch gap-3 mb-10">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-neutral-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <line x1="16.5" y1="16.5" x2="21" y2="21" />
                    </svg>
                </div>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       aria-label="Cari nama instansi atau alamat"
                       placeholder="Cari nama instansi atau alamat…"
                       class="block w-full rounded bg-white py-2.5 pl-10 pr-3 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
            </div>
            <button type="submit"
                    class="font-medium whitespace-nowrap rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                Cari instansi
            </button>
        </form>

        {{-- Section Title & Count --}}
        <div class="flex items-center justify-between pb-4 border-b border-neutral-200 mb-6">
            <h2 class="text-lg font-bold tracking-tight text-neutral-900">
                {{ $totalAktif }} instansi bantuan
            </h2>
            <span class="text-xs text-neutral-600">
                Menampilkan instansi aktif
            </span>
        </div>

        {{-- Grid Cards --}}
        @if($instansis->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($instansis as $instansi)
                    <article class="bg-white border border-neutral-200 rounded-xl p-6 flex flex-col justify-between hover:border-neutral-400 transition min-h-[240px]">
                        <div>
                            <h3 class="text-lg font-bold tracking-tight text-neutral-900 leading-snug">
                                <a href="{{ route('instansi.publik.show', $instansi) }}" class="hover:underline">
                                    {{ $instansi->nama_instansi }}
                                </a>
                            </h3>
                            <p class="text-xs text-neutral-600 font-normal mt-1.5">
                                {{ $instansi->alamat }}
                            </p>
                            <p class="text-sm text-neutral-600 mt-1.5 leading-relaxed">
                                {{ $instansi->deskripsi }}
                            </p>
                        </div>

                        <div class="mt-6 pt-4 border-t border-neutral-200 flex items-center justify-between gap-4">
                            @if($instansi->website)
                                <a href="{{ $instansi->website }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-neutral-900 hover:underline inline-flex items-center gap-1.5">
                                    <span>{{ parse_url($instansi->website, PHP_URL_HOST) ?? $instansi->website }}</span>
                                    <span class="text-xs" aria-hidden="true">↗</span>
                                    <span class="sr-only">(tab baru)</span>
                                </a>
                            @else
                                <span class="text-xs font-normal text-neutral-600">
                                    Situs web belum tersedia
                                </span>
                            @endif

                            <a href="{{ route('instansi.publik.show', $instansi) }}" class="text-xs font-medium text-brand-700 hover:underline whitespace-nowrap">
                                Lihat detail →
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="text-center py-16 px-4 bg-white border border-dashed border-neutral-200 rounded-xl">
                <p class="text-base font-medium text-neutral-900">Tidak ada instansi bantuan ditemukan.</p>
                <p class="text-sm text-neutral-600 mt-1">Coba gunakan kata kunci pencarian yang lain.</p>
            </div>
        @endif

        {{-- Footer Disclaimers --}}
        <div class="mt-12 pt-6 border-t border-neutral-200/60 space-y-2">
            <p class="text-xs text-neutral-600 font-normal">
                Bukan layanan darurat. Jika ada ancaman langsung, cari tempat aman dan bantuan setempat.
            </p>
            <p class="text-xs text-neutral-600 font-normal">
                Data contoh · Nama, alamat, dan situs instansi pada rancangan ini bersifat fiktif.
            </p>
        </div>
    </div>
</div>
@endsection
