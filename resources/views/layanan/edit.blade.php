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
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Ubah layanan bantuan</h1>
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

            <form method="POST" action="{{ route('instansi.layanan.update', [$instansi, $layanan]) }}" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Nama Layanan --}}
                <div class="space-y-2">
                    <label for="nama_layanan" class="block text-xs font-medium text-neutral-900">
                        Nama layanan <span class="text-safety-rose">*</span>
                    </label>
                    <input
                        type="text"
                        id="nama_layanan"
                        name="nama_layanan"
                        value="{{ old('nama_layanan', $layanan->nama_layanan) }}"
                        placeholder="Contoh: Pendampingan psikologis"
                        maxlength="150"
                        required
                        class="w-full h-10 rounded bg-white px-4 text-sm text-neutral-900 placeholder:text-neutral-500 outline outline-1 -outline-offset-1 outline-line-strong focus:outline-2 focus:outline-neutral-900 transition-all"
                    />
                    @error('nama_layanan')
                        <p class="text-xs text-safety-rose">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Deskripsi --}}
                <div class="space-y-2">
                    <label for="deskripsi" class="block text-xs font-medium text-neutral-900">
                        Deskripsi <span class="text-safety-rose">*</span>
                    </label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="5"
                        placeholder="Jelaskan bantuan yang diberikan oleh layanan ini."
                        required
                        class="w-full min-h-[144px] rounded bg-white p-4 text-sm text-neutral-900 placeholder:text-neutral-500 outline outline-1 -outline-offset-1 outline-line-strong focus:outline-2 focus:outline-neutral-900 transition-all resize-y"
                    >{{ old('deskripsi', $layanan->deskripsi) }}</textarea>
                    <div class="text-xs text-neutral-600">
                        Gunakan bahasa yang jelas, tidak menghakimi, dan mudah dipahami.
                    </div>
                    @error('deskripsi')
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
                <h2 class="text-lg font-bold tracking-tight leading-tight text-neutral-900">Bantuan yang mudah dipahami</h2>
                <p class="text-sm text-neutral-600 leading-relaxed">
                    Jelaskan bentuk pendampingan dan tujuannya agar pengguna dapat memahami pilihan bantuan.
                </p>
                <div class="h-px w-full bg-neutral-200"></div>
                <p class="text-sm text-neutral-600 leading-relaxed">
                    Satu layanan untuk setiap entri. Tambahkan layanan lain dari daftar.
                </p>
            </div>

            <div class="text-xs text-neutral-600 px-2">
                Data contoh · Seluruh informasi pada rancangan ini bersifat fiktif.
            </div>
        </div>
    </div>

</div>
@endsection
