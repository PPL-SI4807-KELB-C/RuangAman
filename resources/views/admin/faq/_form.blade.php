{{-- Pertanyaan --}}
<div>
    <label for="pertanyaan" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Pertanyaan <span class="text-safety-rose">*</span>
    </label>
    <textarea name="pertanyaan"
              id="pertanyaan"
              rows="2"
              required
              placeholder="Tuliskan pertanyaan yang sering ditanyakan pengguna."
              class="w-full min-h-[72px] bg-white text-sm text-neutral-900 placeholder:text-neutral-500 px-3.5 py-2.5 rounded border @error('pertanyaan') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition resize-y">{{ old('pertanyaan', $faq->pertanyaan) }}</textarea>
    @error('pertanyaan')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Jawaban --}}
<div>
    <label for="jawaban" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Jawaban <span class="text-safety-rose">*</span>
    </label>
    <textarea name="jawaban"
              id="jawaban"
              rows="6"
              required
              placeholder="Tuliskan jawaban yang jelas, ringkas, dan tidak menghakimi."
              class="w-full min-h-[176px] bg-white text-sm text-neutral-900 placeholder:text-neutral-500 px-3.5 py-2.5 rounded border @error('jawaban') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition resize-y">{{ old('jawaban', $faq->jawaban) }}</textarea>
    @error('jawaban')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Urutan tampil --}}
<div>
    <label for="urutan" class="block text-xs font-semibold text-neutral-800 mb-1.5">
        Urutan tampil <span class="text-safety-rose">*</span>
    </label>
    <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6">
        <input type="number"
               name="urutan"
               id="urutan"
               min="1"
               step="1"
               required
               value="{{ old('urutan', $faq->urutan ?? 1) }}"
               class="w-36 bg-white text-sm text-neutral-900 px-3.5 py-2.5 rounded border @error('urutan') border-safety-rose @else border-line-strong @enderror focus:outline-none focus:border-neutral-900 focus:ring-1 focus:ring-neutral-900 transition">
        <span class="text-sm text-neutral-600">
            Angka lebih kecil ditampilkan lebih dahulu.
        </span>
    </div>
    <p class="text-xs text-neutral-600 mt-2">
        Gunakan bilangan bulat mulai dari 1.
    </p>
    @error('urutan')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Status publikasi --}}
<div x-data="{ currentStatus: '{{ old('status_publikasi', $faq->status_publikasi ?? 'draft') }}' }">
    <span class="block text-xs font-medium text-neutral-900 mb-2">
        Status publikasi <span class="text-safety-rose">*</span>
    </span>
    <div class="flex flex-wrap items-center gap-4">
        <label class="inline-flex items-center justify-start min-w-[164px] px-4 py-2.5 rounded-lg text-sm font-medium border border-neutral-200 cursor-pointer transition"
               :class="currentStatus === 'draft' ? 'bg-surface text-neutral-900' : 'bg-white text-neutral-600'">
            <input type="radio" name="status_publikasi" value="draft" x-model="currentStatus" class="sr-only">
            <span class="mr-2" aria-hidden="true" x-text="currentStatus === 'draft' ? '◉' : '○'"></span>
            <span>Draf</span>
        </label>
        <label class="inline-flex items-center justify-start min-w-[240px] px-4 py-2.5 rounded-lg text-sm font-medium border border-neutral-200 cursor-pointer transition"
               :class="currentStatus === 'published' ? 'bg-surface text-neutral-900' : 'bg-white text-neutral-600'">
            <input type="radio" name="status_publikasi" value="published" x-model="currentStatus" class="sr-only">
            <span class="mr-2" aria-hidden="true" x-text="currentStatus === 'published' ? '◉' : '○'"></span>
            <span>Dipublikasikan</span>
        </label>
    </div>
    <p class="text-xs text-neutral-600 mt-2">
        Draf hanya terlihat oleh admin. FAQ yang dipublikasikan tampil kepada publik.
    </p>
    @error('status_publikasi')
        <p class="text-xs text-safety-rose mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Action Buttons --}}
<div class="pt-4 flex items-center gap-4">
    <button type="submit"
            class="font-medium rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
        {{ $submitLabel }}
    </button>
    <a href="{{ route('admin.faq.index') }}"
       class="font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-neutral-800 hover:bg-neutral-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
        Batal
    </a>
</div>
