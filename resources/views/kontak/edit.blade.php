@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8 space-y-8">

    {{-- Back Link --}}
    <div>
        <a
            href="{{ route('instansi.layanan.index', $instansi) }}"
            class="inline-flex items-center gap-2 text-xs text-neutral-600 hover:text-neutral-900 hover:underline transition-colors"
        >
            <span>&larr;</span>
            <span>Kembali ke layanan & kontak</span>
        </a>
    </div>

    {{-- Title & Subtitle --}}
    <div class="space-y-2">
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Ubah kontak bantuan</h1>
        <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-neutral-600">Kolom bertanda * wajib diisi. Informasi ini ditampilkan kepada publik.</p>
    </div>

    {{-- Two Column Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Left Column: Form (approx 704px) --}}
        <div class="lg:col-span-8 space-y-6">
            {{-- Instansi Box (Read Only) --}}
            <div class="rounded-lg bg-surface p-5 space-y-1">
                <div class="text-xs font-medium tracking-wider text-neutral-600 uppercase">INSTANSI BANTUAN *</div>
                <div class="text-base font-semibold text-neutral-900">{{ $instansi->nama_instansi }}</div>
                <div class="text-xs text-neutral-600">Instansi dipilih dari daftar. Data instansi tidak diubah pada formulir ini.</div>
            </div>

            <form method="POST" action="{{ route('instansi.kontak.update', [$instansi, $kontak]) }}" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Jenis Kontak --}}
                <div class="space-y-2">
                    <label for="jenis_kontak" class="block text-xs font-medium text-neutral-900">
                        Jenis kontak <span class="text-safety-rose">*</span>
                    </label>
                    <div class="relative">
                        <select
                            id="jenis_kontak"
                            name="jenis_kontak"
                            required
                            class="w-full h-10 appearance-none rounded bg-white px-4 pr-10 text-sm text-neutral-900 outline outline-1 -outline-offset-1 outline-line-strong focus:outline-2 focus:outline-neutral-900 transition-all cursor-pointer"
                        >
                            <option value="">Pilih jenis kontak</option>
                            @foreach ($jenisKontak as $jenis)
                                <option value="{{ $jenis }}" @selected(old('jenis_kontak', $kontak->jenis_kontak) === $jenis)>
                                    {{ match ($jenis) {
                                        'telepon'   => 'Telepon',
                                        'whatsapp'  => 'WhatsApp',
                                        'email'     => 'Email',
                                        'hotline'   => 'Hotline',
                                        'website'   => 'Situs web',
                                        default     => ucfirst($jenis),
                                    } }}
                                </option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-neutral-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </div>
                    @error('jenis_kontak')
                        <p class="text-xs text-safety-rose">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nilai Kontak --}}
                <div class="space-y-2">
                    <label for="nilai_kontak" class="block text-xs font-medium text-neutral-900">
                        Nilai kontak <span class="text-safety-rose">*</span>
                    </label>
                    <input
                        type="text"
                        id="nilai_kontak"
                        name="nilai_kontak"
                        value="{{ old('nilai_kontak', $kontak->nilai_kontak) }}"
                        placeholder="Contoh: bantuan@instansi.org"
                        maxlength="150"
                        required
                        class="w-full h-10 rounded bg-white px-4 text-sm text-neutral-900 placeholder:text-neutral-500 outline outline-1 -outline-offset-1 outline-line-strong focus:outline-2 focus:outline-neutral-900 transition-all"
                    />
                    <div class="text-xs text-neutral-600">
                        Sesuaikan format dengan jenis kontak: email, telepon, atau situs web.
                    </div>
                    @error('nilai_kontak')
                        <p class="text-xs text-safety-rose">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Keterangan (opsional) --}}
                <div class="space-y-2">
                    <label for="keterangan" class="block text-xs font-medium text-neutral-900">
                        Keterangan (opsional)
                    </label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="3"
                        maxlength="200"
                        placeholder="Contoh: Senin–Jumat, 09.00–16.00 WIB"
                        class="w-full min-h-[104px] rounded bg-white p-4 text-sm text-neutral-900 placeholder:text-neutral-500 outline outline-1 -outline-offset-1 outline-line-strong focus:outline-2 focus:outline-neutral-900 transition-all resize-y"
                    >{{ old('keterangan', $kontak->keterangan) }}</textarea>
                    <div class="text-xs text-neutral-600">
                        Tambahkan tujuan penggunaan kontak atau waktu yang dapat dihubungi.
                    </div>
                    @error('keterangan')
                        <p class="text-xs text-safety-rose">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Buttons --}}
                <div class="flex items-center gap-4 pt-4">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                    >
                        Simpan perubahan
                    </button>
                    <a
                        href="{{ route('instansi.layanan.index', $instansi) }}"
                        class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-neutral-800 hover:bg-neutral-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>

        {{-- Right Column: Information Sidebar (approx 320px) --}}
        <div class="lg:col-span-4 space-y-4">
            <div class="rounded-xl bg-surface p-6 space-y-4">
                <h2 class="text-lg font-bold tracking-tight leading-tight text-neutral-900">Kontak yang mudah diakses</h2>
                <p class="text-sm text-neutral-600 leading-relaxed">
                    Gunakan kontak resmi instansi yang dapat diakses publik. Jangan memasukkan nomor pribadi tanpa izin.
                </p>
                <div class="h-px w-full bg-neutral-200"></div>
                <p class="text-sm text-neutral-600 leading-relaxed">
                    Satu kontak untuk setiap entri. Tambahkan kontak lain dari daftar.
                </p>
            </div>

            <div class="text-xs text-neutral-600 px-2">
                Data contoh · Seluruh informasi pada rancangan ini bersifat fiktif.
            </div>
        </div>
    </div>

</div>
@endsection
