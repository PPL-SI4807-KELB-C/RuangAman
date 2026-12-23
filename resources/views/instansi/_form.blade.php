@php
    $instansi ??= null;
@endphp

{{-- Nama Instansi --}}
<div>
    <label for="nama_instansi" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Nama instansi <span class="text-safety-rose">*</span>
    </label>
    <input type="text"
           name="nama_instansi"
           id="nama_instansi"
           value="{{ old('nama_instansi', $instansi?->nama_instansi) }}"
           placeholder="Contoh: Pusat Bantuan Harmoni"
           required
           class="w-full bg-white text-sm text-neutral-900 placeholder:text-neutral-500 px-3.5 py-2.5 rounded border @error('nama_instansi') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition">
    @error('nama_instansi')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Alamat Lengkap --}}
<div>
    <label for="alamat" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Alamat lengkap <span class="text-safety-rose">*</span>
    </label>
    <textarea name="alamat"
              id="alamat"
              rows="3"
              required
              placeholder="Tuliskan alamat lengkap instansi"
              class="w-full bg-white text-sm text-neutral-900 placeholder:text-neutral-500 px-3.5 py-2.5 rounded border @error('alamat') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition resize-y">{{ old('alamat', $instansi?->alamat) }}</textarea>
    <p class="text-xs text-neutral-600 mt-1">
        Isi sebagai teks bebas, termasuk kota/kabupaten dan provinsi.
    </p>
    @error('alamat')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Deskripsi --}}
<div>
    <label for="deskripsi" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Deskripsi <span class="text-safety-rose">*</span>
    </label>
    <textarea name="deskripsi"
              id="deskripsi"
              rows="4"
              required
              placeholder="Jelaskan profil dan fokus pendampingan instansi."
              class="w-full bg-white text-sm text-neutral-900 placeholder:text-neutral-500 px-3.5 py-2.5 rounded border @error('deskripsi') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition resize-y">{{ old('deskripsi', $instansi?->deskripsi) }}</textarea>
    @error('deskripsi')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Situs Web --}}
<div>
    <label for="website" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Situs web (opsional)
    </label>
    <input type="url"
           name="website"
           id="website"
           value="{{ old('website', $instansi?->website) }}"
           placeholder="https://contoh.org"
           class="w-full bg-white text-sm text-neutral-900 placeholder:text-neutral-500 px-3.5 py-2.5 rounded border @error('website') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition">
    <p class="text-xs text-neutral-600 mt-1">
        Gunakan alamat lengkap dengan https://. Kosongkan jika belum tersedia.
    </p>
    @error('website')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Status --}}
<div x-data="{ currentStatus: '{{ old('status', $instansi?->status ?? 'aktif') }}' }">
    <span class="block text-xs font-medium text-neutral-900 mb-2">
        Status <span class="text-safety-rose">*</span>
    </span>
    <div class="flex items-center gap-3">
        <label class="inline-flex items-center justify-center min-w-[164px] px-5 py-2.5 rounded-lg text-sm font-medium cursor-pointer transition"
               :class="currentStatus === 'aktif' ? 'bg-surface text-neutral-900' : 'bg-white border border-neutral-200 text-neutral-600'">
            <input type="radio" name="status" value="aktif" x-model="currentStatus" class="sr-only">
            <span class="mr-2" aria-hidden="true" x-text="currentStatus === 'aktif' ? '◉' : '○'"></span>
            <span>Aktif</span>
        </label>
        <label class="inline-flex items-center justify-center min-w-[164px] px-5 py-2.5 rounded-lg text-sm font-medium cursor-pointer transition"
               :class="currentStatus === 'nonaktif' ? 'bg-surface text-neutral-900' : 'bg-white border border-neutral-200 text-neutral-600'">
            <input type="radio" name="status" value="nonaktif" x-model="currentStatus" class="sr-only">
            <span class="mr-2" aria-hidden="true" x-text="currentStatus === 'nonaktif' ? '◉' : '○'"></span>
            <span>Nonaktif</span>
        </label>
    </div>
    <p class="text-xs text-neutral-600 mt-2">
        Instansi aktif ditampilkan di direktori publik. Nonaktif hanya terlihat oleh admin.
    </p>
    @error('status')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Action Buttons --}}
<div class="pt-4 flex items-center gap-4">
    <button type="submit"
            class="font-medium rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
        {{ $submitLabel }}
    </button>
    <a href="{{ route('instansi.index') }}"
       class="font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-neutral-800 hover:bg-neutral-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
        Batal
    </a>
</div>
