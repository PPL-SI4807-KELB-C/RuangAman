@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10">
        {{-- Breadcrumb --}}
        <div class="text-xs text-neutral-600 mb-2">
            <a href="{{ url('/') }}" class="hover:text-neutral-900">Beranda</a> &nbsp;/&nbsp; <span>Pusat bantuan</span>
        </div>

        {{-- Page Header --}}
        <div class="mb-8">
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-[1.15] text-neutral-900">
                Ada yang ingin Anda ketahui?
            </h1>
            <p class="text-sm text-neutral-600 mt-1.5 leading-relaxed">
                Temukan jawaban tentang akun, pelaporan, dan privasi di RuangAman.<br/>
                Anda dapat membaca informasi ini tanpa masuk ke akun.
            </p>
        </div>

        {{-- Search Bar --}}
        <form method="GET" action="{{ route('faq.index') }}" class="flex flex-col sm:flex-row items-stretch gap-3 mb-10">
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
                       aria-label="Cari pertanyaan atau kata kunci"
                       placeholder="Cari pertanyaan atau kata kunci…"
                       class="block w-full rounded bg-white py-2.5 pl-10 pr-3 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
            </div>
            <button type="submit"
                    class="font-medium whitespace-nowrap rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                Cari jawaban
            </button>
        </form>

        {{-- Two Column Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            {{-- Left Column: FAQ List --}}
            <div class="lg:col-span-8">
                @if($faqs->isNotEmpty())
                    <div class="divide-y divide-neutral-200">
                        @foreach($faqs as $faq)
                            <article class="py-6 first:pt-2">
                                <h2 class="text-lg font-bold tracking-tight text-neutral-900 leading-snug">
                                    {{ $faq->pertanyaan }}
                                </h2>
                                <p class="text-sm text-neutral-600 mt-1.5 leading-relaxed whitespace-pre-line">{{ $faq->jawaban }}</p>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-14 px-4 bg-white border border-dashed border-neutral-200 rounded-xl">
                        <p class="text-base font-medium text-neutral-900">Tidak ada pertanyaan yang sesuai.</p>
                        <p class="text-sm text-neutral-600 mt-1">Coba kata kunci lain atau tampilkan semua pertanyaan.</p>
                        @if($search !== '')
                            <div class="mt-4">
                                <a href="{{ route('faq.index') }}"
                                   class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-neutral-800 hover:bg-neutral-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                                    Tampilkan semua
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                <p class="text-xs text-neutral-600 mt-10">
                    Pratinjau pusat bantuan · Konten FAQ contoh.
                </p>
            </div>

            {{-- Right Column: Support Sidebar --}}
            <div class="lg:col-span-4 space-y-8">
                <div class="bg-surface rounded-xl p-6 text-neutral-900">
                    <h2 class="text-lg font-bold tracking-tight leading-snug">
                        Butuh pilihan bantuan lain?
                    </h2>
                    <p class="text-sm text-neutral-600 mt-4 leading-relaxed">
                        Jelajahi instansi bantuan untuk menemukan informasi lembaga dan cara menghubunginya.
                    </p>

                    <div class="mt-6 space-y-3">
                        <a href="{{ route('instansi.publik') }}"
                           class="w-full inline-flex items-center justify-between font-medium rounded px-4 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                            <span>Cari instansi bantuan</span>
                            <span aria-hidden="true">↗</span>
                        </a>
                        <a href="{{ route('lacak.form') }}"
                           class="w-full inline-flex items-center justify-start bg-white hover:bg-white border border-neutral-200 text-neutral-900 text-sm font-medium rounded px-4 py-3 transition">
                            Lacak laporan
                        </a>
                    </div>
                </div>

                <div class="space-y-3 px-1">
                    <h3 class="text-lg font-bold tracking-tight text-neutral-900 leading-snug">
                        Keselamatan Anda utama
                    </h3>
                    <p class="text-sm text-neutral-600 leading-relaxed">
                        RuangAman bukan layanan darurat. Jika ada ancaman langsung, cari tempat aman dan bantuan setempat.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
