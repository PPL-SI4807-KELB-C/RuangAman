@extends('layouts.app')

@section('title', 'RuangAman — Layanan Pelaporan Kekerasan Berbasis Gender')

@section('content')
<div class="w-full">

    {{-- SECTION 1: HERO (PUTIH) --}}
    <section class="relative isolate w-full overflow-hidden bg-white py-16 sm:py-20">
        {{-- Blob hijau yang berubah bentuk perlahan di latar hero --}}
        <div class="ra-blob -z-10 -right-24 -top-24 h-96 w-96 bg-brand-100/80" aria-hidden="true"></div>
        <div class="ra-blob ra-blob-2 -z-10 -left-32 bottom-0 h-80 w-80 bg-brand-50" aria-hidden="true"></div>
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            {{-- Hero Left Content --}}
            <div class="lg:col-span-7 space-y-6">
                <p data-masuk class="text-xs font-medium text-neutral-600 uppercase tracking-wider">
                    Pelaporan dan pendampingan
                </p>
                <h1 data-masuk data-delay="80" class="text-4xl sm:text-5xl font-extrabold text-neutral-900 tracking-tight leading-[1.15]">
                    RuangAman,<br>
                    layanan pelaporan<br>
                    <span class="ra-teks-gradien">kekerasan berbasis gender.</span>
                </h1>
                <p data-masuk data-delay="160" class="text-base text-neutral-600 leading-relaxed max-w-xl">
                    Sampaikan pengalaman sesuai kesiapan Anda. Gunakan alias, pilih informasi yang ingin dibagikan, dan lacak tindak lanjutnya.
                </p>
                <div data-masuk data-delay="240" class="pt-2 flex flex-wrap items-center gap-4">
                    <a href="{{ auth()->user()?->isPelapor() ? route('laporan.create') : (auth()->check() ? route('dashboard') : route('register')) }}" class="ra-tombol-kilau ra-denyut group inline-flex items-center justify-center gap-2 rounded bg-brand-600 hover:bg-brand-700 text-white font-medium text-sm px-6 py-2.5 shadow-xs transition duration-200 ease-out hover:shadow-lg hover:shadow-brand-600/25 motion-safe:hover:-translate-y-0.5 motion-safe:active:scale-[0.97]">
                        Buat laporan
                        <svg class="h-4 w-4 transition-transform duration-200 motion-safe:group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </a>
                    <a href="{{ route('lacak.form') }}" class="text-sm font-medium text-neutral-800 hover:text-brand-700 hover:underline underline-offset-4 transition-colors px-2 py-1">
                        Lacak laporan Anda
                    </a>
                </div>
            </div>

            {{-- Hero Right Card (Abu-abu di dalam background putih) --}}
            <div class="lg:col-span-5 space-y-6">
                <div data-masuk data-delay="120">
                    <img src="{{ asset('images/ilustrasi/hero.svg') }}" width="480" height="380" class="ra-melayang mx-auto w-full max-w-md h-auto"
                         alt="Ilustrasi seseorang duduk tenang di sudut ruang aman sambil mengirim pesan yang terlindungi">
                </div>
                <div data-masuk data-delay="320" class="rounded-xl bg-surface p-6 sm:p-7 space-y-5 border border-neutral-200/60">
                    <div class="flex items-center gap-2 text-neutral-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        <h2 class="text-sm font-semibold text-neutral-900">Kendali tetap pada Anda</h2>
                    </div>
                    
                    <ul class="space-y-2 text-xs text-neutral-700">
                        <li>Tidak perlu nama asli.</li>
                        <li>Akun cukup memakai alias.</li>
                        <li>Lampiran bersifat opsional.</li>
                    </ul>

                    <p class="text-[11px] leading-relaxed text-neutral-600 pt-3 border-t border-neutral-300/60">
                        Bukan layanan darurat. Jika ada ancaman langsung, cari tempat aman dan bantuan setempat.
                    </p>
                </div>
            </div>
        </div>

        @if ($pengumumanTerbaru->isNotEmpty())
            {{-- FR-31: pengumuman terbaru tampil di beranda --}}
            <div class="mx-auto max-w-6xl px-4 sm:px-6 mt-14 sm:mt-16">
                <div class="border-t border-neutral-300/60 pt-8">
                    <div class="flex items-baseline justify-between gap-6">
                        <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">Pengumuman terbaru</p>
                        <a href="{{ route('pengumuman.index') }}" class="text-sm font-medium text-neutral-800 hover:text-neutral-900 hover:underline">
                            Semua pengumuman
                        </a>
                    </div>
                    <ul class="mt-6 border-y border-neutral-200/70">
                        @foreach ($pengumumanTerbaru as $item)
                            <li class="border-t border-neutral-200/70 first:border-t-0">
                                <a href="{{ route('pengumuman.show', $item) }}" class="group grid grid-cols-1 gap-x-6 gap-y-1 py-4 sm:grid-cols-[8rem_1fr]">
                                    <span class="text-xs text-neutral-600">{{ $item->mulai_tayang->translatedFormat('d F Y') }}</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-neutral-900 group-hover:text-brand-700">{{ $item->judul }}</span>
                                        <span class="mt-1 line-clamp-1 text-xs leading-relaxed text-neutral-600">{{ $item->isi }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </section>

    {{-- Pita berjalan: poin keamanan utama (berhenti saat disorot) --}}
    <section class="w-full bg-brand-700 py-4 text-sm font-medium text-white" aria-label="Jaminan keamanan RuangAman">
        <div class="ra-marquee overflow-hidden">
            <div class="ra-marquee-isi flex w-max">
                <ul class="flex">
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0" /></svg>Tanpa nama asli</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66L9.41 17.41a2 2 0 0 1-2.83-2.83l8.49-8.48" /></svg>Lampiran opsional</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11h18v11H3zM7 11V7a5 5 0 0 1 10 0v4" /></svg>Kode laporan pribadi</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>Pendampingan konselor</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5" /></svg>Tindak lanjut atas persetujuan Anda</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" /></svg>Keluar cepat dengan Esc dua kali</li>
                </ul>
                <ul class="flex" aria-hidden="true">
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0" /></svg>Tanpa nama asli</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66L9.41 17.41a2 2 0 0 1-2.83-2.83l8.49-8.48" /></svg>Lampiran opsional</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11h18v11H3zM7 11V7a5 5 0 0 1 10 0v4" /></svg>Kode laporan pribadi</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>Pendampingan konselor</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5" /></svg>Tindak lanjut atas persetujuan Anda</li>
                    <li class="inline-flex items-center gap-2 whitespace-nowrap px-6"><svg class="h-4 w-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" /></svg>Keluar cepat dengan Esc dua kali</li>
                </ul>
            </div>
        </div>
    </section>

    {{-- SECTION 2: DUKUNGAN SESUAI KEBUTUHAN ANDA (ABU-ABU #f2f2f2 PENUH) --}}
    <section id="layanan" class="w-full bg-surface py-16 sm:py-20 border-y border-neutral-200/70">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div data-reveal class="mb-12">
                <h2 class="text-2xl font-bold text-neutral-900 tracking-tight">Dukungan sesuai kebutuhan Anda</h2>
                <p class="text-xs text-neutral-600 mt-1">Anda dapat memulai dari layanan yang paling relevan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                {{-- Fitur 1 --}}
                <div data-reveal data-delay="0" class="group -m-3 space-y-2.5 rounded-xl p-3 transition duration-300 ease-out hover:bg-white hover:shadow-md motion-safe:hover:-translate-y-1">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-brand-100 text-brand-700 transition duration-300 group-hover:bg-brand-600 group-hover:text-white motion-safe:group-hover:scale-110 motion-safe:group-hover:-rotate-6">
                        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <line x1="16" y1="13" x2="8" y2="13" />
                            <line x1="16" y1="17" x2="8" y2="17" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-neutral-900">Laporan anonim</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Ceritakan kejadian tanpa mencantumkan nama asli.
                    </p>
                </div>

                {{-- Fitur 2 --}}
                <div data-reveal data-delay="90" class="group -m-3 space-y-2.5 rounded-xl p-3 transition duration-300 ease-out hover:bg-white hover:shadow-md motion-safe:hover:-translate-y-1">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-brand-100 text-brand-700 transition duration-300 group-hover:bg-brand-600 group-hover:text-white motion-safe:group-hover:scale-110 motion-safe:group-hover:-rotate-6">
                        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-neutral-900">Konseling</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Ajukan pendampingan melalui laporan Anda.
                    </p>
                </div>

                {{-- Fitur 3 --}}
                <div data-reveal data-delay="180" class="group -m-3 space-y-2.5 rounded-xl p-3 transition duration-300 ease-out hover:bg-white hover:shadow-md motion-safe:hover:-translate-y-1">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-brand-100 text-brand-700 transition duration-300 group-hover:bg-brand-600 group-hover:text-white motion-safe:group-hover:scale-110 motion-safe:group-hover:-rotate-6">
                        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-neutral-900">Lacak status</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Lihat perkembangan dengan kode laporan pribadi.
                    </p>
                </div>

                {{-- Fitur 4 --}}
                <div data-reveal data-delay="270" class="group -m-3 space-y-2.5 rounded-xl p-3 transition duration-300 ease-out hover:bg-white hover:shadow-md motion-safe:hover:-translate-y-1">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-brand-100 text-brand-700 transition duration-300 group-hover:bg-brand-600 group-hover:text-white motion-safe:group-hover:scale-110 motion-safe:group-hover:-rotate-6">
                        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-neutral-900">Edukasi & direktori</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Kenali bentuk kekerasan dan pilihan layanan bantuan.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 3: ALUR PELAPORAN (PUTIH) --}}
    <section id="alur-pelaporan" class="w-full bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div data-reveal class="mb-12">
                <h2 class="text-2xl font-bold text-neutral-900 tracking-tight">Alur pelaporan</h2>
                <p class="text-xs text-neutral-600 mt-1">Tahapan yang dapat Anda ikuti, tanpa harus menceritakan semuanya sekaligus.</p>
            </div>

            <svg class="ra-garis -mt-4 mb-6 hidden h-10 w-full md:block" data-reveal viewBox="0 0 1000 40" preserveAspectRatio="none" aria-hidden="true">
                <path d="M160 20C330 -4 330 44 500 20S670 -4 840 20" fill="none" stroke="#86efac" stroke-width="3" stroke-linecap="round" stroke-dasharray="1000" vector-effect="non-scaling-stroke" />
                <circle cx="160" cy="20" r="6" fill="#15803d" /><circle cx="500" cy="20" r="6" fill="#15803d" /><circle cx="840" cy="20" r="6" fill="#15803d" />
            </svg>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
                <div data-reveal data-delay="0" class="group space-y-2">
                    <div class="mb-4 overflow-hidden rounded-2xl">
                        <img src="{{ asset('images/ilustrasi/langkah-1.svg') }}" width="240" height="150" alt="" class="w-full h-auto transition-transform duration-500 ease-out motion-safe:group-hover:scale-105" loading="lazy">
                    </div>
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 font-mono text-[11px] font-semibold text-white transition-transform duration-300 motion-safe:group-hover:scale-110">01</span>
                    <h3 class="text-sm font-semibold text-neutral-900">Sampaikan laporan</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Pilih kategori dan tulis kronologi sebatas yang nyaman Anda bagikan.
                    </p>
                </div>

                <div data-reveal data-delay="120" class="group space-y-2">
                    <div class="mb-4 overflow-hidden rounded-2xl">
                        <img src="{{ asset('images/ilustrasi/langkah-2.svg') }}" width="240" height="150" alt="" class="w-full h-auto transition-transform duration-500 ease-out motion-safe:group-hover:scale-105" loading="lazy">
                    </div>
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 font-mono text-[11px] font-semibold text-white transition-transform duration-300 motion-safe:group-hover:scale-110">02</span>
                    <h3 class="text-sm font-semibold text-neutral-900">Simpan kode Anda</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Kode enam karakter digunakan untuk membuka perkembangan laporan.
                    </p>
                </div>

                <div data-reveal data-delay="240" class="group space-y-2">
                    <div class="mb-4 overflow-hidden rounded-2xl">
                        <img src="{{ asset('images/ilustrasi/langkah-3.svg') }}" width="240" height="150" alt="" class="w-full h-auto transition-transform duration-500 ease-out motion-safe:group-hover:scale-105" loading="lazy">
                    </div>
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 font-mono text-[11px] font-semibold text-white transition-transform duration-300 motion-safe:group-hover:scale-110">03</span>
                    <h3 class="text-sm font-semibold text-neutral-900">Tentukan tindak lanjut</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Tim meninjau laporan. Pendampingan dilakukan dengan persetujuan Anda.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 4: PRIVASI SEJAK LANGKAH PERTAMA (ABU-ABU #f2f2f2 PENUH) --}}
    <section class="w-full bg-surface py-16 sm:py-20 border-y border-neutral-200/70">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-5 space-y-1">
                <h2 class="text-2xl font-bold text-neutral-900 tracking-tight">Privasi sejak langkah pertama</h2>
                <p class="text-xs text-neutral-600">Bagikan hanya yang diperlukan.</p>
                <div data-reveal data-delay="120" class="pt-5">
                    <img src="{{ asset('images/ilustrasi/privasi.svg') }}" width="360" height="230" alt="" class="w-full max-w-sm h-auto rounded-xl border border-neutral-200/70 transition duration-300 hover:shadow-lg motion-safe:hover:-translate-y-1" loading="lazy">
                </div>
            </div>

            <div class="lg:col-span-7 space-y-6">
                <div class="space-y-1 border-b border-neutral-300/60 pb-5">
                    <h3 class="text-sm font-semibold text-neutral-900">Konselor hanya melihat alias</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Gunakan nama samaran. Hindari alamat lengkap, nomor identitas, dan informasi pribadi orang lain di dalam kronologi.
                    </p>
                </div>

                <div class="space-y-1">
                    <h3 class="text-sm font-semibold text-neutral-900">Akses laporan melalui kode pribadi</h3>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Simpan kode di tempat yang aman. Jangan bagikan kepada orang lain.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 5: PERTANYAAN UMUM (PUTIH) --}}
    @php
        $pertanyaanUmum = [
            'Apakah saya harus menggunakan nama asli?' => 'Tidak. Anda cukup memakai alias. Akun Pelapor tetap diperlukan agar Anda dapat memantau status dan menerima pemberitahuan, sementara mode anonim menyembunyikan identitas Anda dari konselor.',
            'Bagaimana jika saya belum memiliki bukti?' => 'Lampiran tidak wajib. Anda tetap dapat menyampaikan laporan.',
            'Apakah laporan langsung diteruskan ke pihak lain?' => 'Tidak secara otomatis. Rencana tindak lanjut dibahas dengan Anda.',
            'Bagaimana jika kode laporan hilang?' => 'Laporan yang Anda buat dari akun tersimpan di dashboard, sehingga tetap dapat dibuka meski kode lupa. Kode dipakai untuk membuka laporan lewat halaman lacak tanpa login, jadi simpan dengan aman.',
        ];
    @endphp
    <section class="w-full bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
            {{-- Di HP pembungkus dilebur supaya kotak bantuan tampil setelah daftar pertanyaan. --}}
            <div class="contents lg:block lg:col-span-5 lg:sticky lg:top-28 lg:space-y-6">
                <div class="order-1 space-y-1">
                    <h2 class="text-2xl font-bold text-neutral-900 tracking-tight">Pertanyaan umum</h2>
                    <p class="text-sm text-neutral-600">Informasi sebelum melapor.</p>
                </div>

                <div class="order-3 rounded-xl bg-surface p-6 space-y-4">
                    <div class="space-y-1">
                        <h3 class="text-sm font-semibold text-neutral-900">Masih ada pertanyaan?</h3>
                        <p class="text-sm text-neutral-600 leading-relaxed">
                            Temukan jawaban lain tentang akun, pelaporan, dan privasi. Anda tidak perlu masuk ke akun.
                        </p>
                    </div>
                    <x-button :href="route('faq.index')" variant="secondary">Buka Pusat Bantuan</x-button>
                </div>
            </div>

            <div class="order-2 lg:col-span-7 divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($pertanyaanUmum as $pertanyaan => $jawaban)
                    <details class="group" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded py-5 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 [&::-webkit-details-marker]:hidden">
                            <h3 class="text-base font-semibold text-neutral-900">{{ $pertanyaan }}</h3>
                            <svg class="h-5 w-5 shrink-0 text-neutral-600 transition-transform duration-200 group-open:rotate-180 motion-reduce:transition-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                            </svg>
                        </summary>
                        <p class="pb-5 pr-9 text-sm text-neutral-600 leading-relaxed">{{ $jawaban }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 6: MULAI LAPORAN (ABU-ABU #f2f2f2 PENUH DENGAN FORM PUTIH) --}}
    <section class="w-full bg-surface py-16 sm:py-20 border-t border-neutral-200/70">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-3">
                <h2 class="text-2xl font-bold text-neutral-900 tracking-tight">Mulai laporan</h2>
                <p class="text-xs text-neutral-600 leading-relaxed max-w-sm">
                    Buat akun alias lebih dulu, lalu lanjutkan ke formulir laporan lengkap. Alias dibawa otomatis dari profil Anda.
                </p>
                <p class="text-xs text-neutral-600">
                    Tanpa nama asli. Mode anonim menyembunyikan identitas Anda dari konselor.
                </p>
            </div>

            <div class="lg:col-span-7">
                {{-- POST + session: kronologi tidak boleh masuk URL/riwayat peramban. --}}
                <form action="{{ route('laporan.draf') }}" method="POST" data-reveal class="rounded-xl border border-neutral-200/80 bg-white p-6 sm:p-7 space-y-5 transition-shadow duration-300 focus-within:shadow-lg focus-within:shadow-brand-600/10">
                    @csrf
                    <p class="text-[11px] font-medium uppercase tracking-wider text-neutral-600">Isian awal</p>

                    <x-select
                        id="draf_kategori"
                        name="kategori"
                        label="Kategori kejadian"
                        placeholder="Pilih yang paling mendekati"
                        :options="[
                            'Siber' => 'Kekerasan digital',
                            'Seksual' => 'Kekerasan seksual',
                            'Psikis' => 'Kekerasan psikis',
                            'Fisik' => 'Kekerasan fisik',
                            'Ekonomi' => 'Kekerasan ekonomi',
                            'Lainnya' => 'Belum yakin / lainnya',
                        ]"
                    />

                    <x-textarea
                        id="draf_kronologi"
                        name="kronologi"
                        label="Kronologi awal"
                        rows="3"
                        placeholder="Tuliskan hal yang ingin Anda sampaikan…"
                        helper="Hindari nama asli dan alamat lengkap. Lampiran dapat ditambahkan di langkah berikutnya."
                    />

                    <x-button type="submit" variant="primary" class="w-full sm:w-auto">
                        {{ auth()->check() && ! auth()->user()->isPelapor() ? 'Buka dashboard' : 'Lanjutkan laporan' }}
                    </x-button>
                </form>
            </div>
        </div>
    </section>

</div>
@endsection
