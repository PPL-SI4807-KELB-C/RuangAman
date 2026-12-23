@extends('layouts.app')

@section('title', 'Pengaturan Profil & Mode Anonim - RuangAman')

@section('content')
<div class="mx-auto max-w-3xl px-4 sm:px-6 py-10">
    <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">

        <div class="mb-6 border-b border-neutral-100 pb-5">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span>
                Privasi & Anonimitas Pelapor
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-neutral-900">
                Pengaturan Profil & Mode Anonim
            </h1>
            <p class="mt-1 text-sm text-neutral-500">
                Atur nama samaran (alias) dan preferensi anonimitas bawaan saat Anda membuat laporan kasus.
            </p>
        </div>

        {{-- Notifikasi Error Validasi --}}
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('profil-pelapor.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Input Nama Alias --}}
            <div>
                <label for="alias" class="mb-1.5 block text-sm font-semibold text-neutral-700">
                    Alias / Nama Samaran <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="alias"
                       name="alias"
                       value="{{ old('alias', $profil->alias ?? $user->nama_tampilan) }}"
                       required
                       minlength="3"
                       maxlength="100"
                       placeholder="Contoh: Bintang Laut"
                       class="w-full rounded-xl border border-neutral-300 px-4 py-2.5 text-sm text-neutral-900 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-200">
                <p class="mt-1.5 text-xs text-neutral-500">
                    Nama samaran ini ditampilkan di bilah navigasi dan digunakan untuk melindungi identitas asli Anda.
                    Alias tidak boleh sama dengan alias pelapor lain.
                </p>
            </div>

            {{-- Input Kontak Opsional --}}
            <div>
                <label for="kontak_opsional" class="mb-1.5 block text-sm font-semibold text-neutral-700">
                    Kontak Tambahan (Opsional)
                </label>
                <input type="text"
                       id="kontak_opsional"
                       name="kontak_opsional"
                       value="{{ old('kontak_opsional', $profil->kontak_opsional) }}"
                       maxlength="100"
                       placeholder="Contoh: Telegram / No. HP alternatif yang aman dihubungi"
                       class="w-full rounded-xl border border-neutral-300 px-4 py-2.5 text-sm text-neutral-900 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-200">
                <p class="mt-1.5 text-xs text-neutral-500">
                    Hanya dapat diakses oleh konselor atau petugas berwenang apabila Anda memerlukan pendampingan lanjutan.
                </p>
            </div>

            {{-- Checkbox Preferensi Mode Anonim Bawaan --}}
            <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-4">
                <label for="preferensi_anonim" class="flex cursor-pointer items-start gap-3">
                    <input type="hidden" name="preferensi_anonim" value="0">
                    <input type="checkbox"
                           id="preferensi_anonim"
                           name="preferensi_anonim"
                           value="1"
                           {{ old('preferensi_anonim', $profil->preferensi_anonim) ? 'checked' : '' }}
                           class="mt-1 h-4 w-4 rounded border-neutral-300 text-brand-600 focus:ring-brand-500">
                    <div>
                        <span class="block text-sm font-semibold text-neutral-900">
                            Aktifkan Mode Anonim Bawaan
                        </span>
                        <span class="mt-0.5 block text-xs leading-relaxed text-neutral-600">
                            Jika dicentang, setiap kali Anda membuat laporan baru, opsi sembunyikan identitas dari konselor akan aktif secara otomatis.
                        </span>
                    </div>
                </label>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex items-center justify-end gap-3 border-t border-neutral-100 pt-5">
                <a href="{{ route('laporan.index') }}"
                   class="rounded-xl px-4 py-2.5 text-sm font-medium text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900">
                    Kembali ke Laporan
                </a>
                <button type="submit"
                        class="rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    Simpan Pengaturan
                </button>
            </div>
        </form>

        {{-- Reset alias (PBI-17) --}}
        <div class="mt-8 border-t border-neutral-100 pt-6">
            <h2 class="text-base font-semibold text-neutral-900">Reset alias</h2>
            <p class="mt-1 text-sm text-neutral-500">
                Ganti alias Anda dengan alias acak, misalnya <span class="font-mono">Pelapor-7KQ2</span>.
                Kontak tambahan dan preferensi mode anonim tidak berubah.
            </p>
            <button type="button"
                    @click="$dispatch('open-confirm-modal', {{ Js::from([
                        'title' => 'Reset alias',
                        'message' => 'Alias Anda saat ini (“' . $profil->alias . '”) akan diganti dengan alias acak. Lanjutkan?',
                        'action' => route('profil-pelapor.reset-alias'),
                        'method' => 'POST',
                        'confirmText' => 'Ya, reset alias',
                        'confirmVariant' => 'brand',
                    ]) }})"
                    class="mt-4 rounded-xl border border-neutral-300 px-4 py-2.5 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-50 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                Reset alias
            </button>
        </div>

        {{-- Hapus akun (PBI-17, UAT-021) --}}
        <div class="mt-8 rounded-xl border border-red-200 bg-red-50/60 p-5"
             x-data="{ modalHapus: {{ $errors->has('password') ? 'true' : 'false' }} }"
             @keydown.escape.window="modalHapus = false">
            <h2 class="text-base font-semibold text-red-800">Hapus akun</h2>
            <p class="mt-1 text-sm leading-relaxed text-red-700">
                Akun, alias, dan kontak tambahan Anda dihapus permanen. Laporan yang sudah Anda kirim
                tetap tersimpan agar kasus bisa terus ditangani, tetapi semuanya menjadi laporan anonim
                tanpa pemilik.
            </p>
            <button type="button"
                    @click="modalHapus = true; $nextTick(() => $refs.passwordHapus.focus())"
                    class="mt-4 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                Hapus akun
            </button>

            {{-- Modal konfirmasi hapus akun --}}
            <div x-show="modalHapus" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="dialog" aria-modal="true" aria-labelledby="judul-modal-hapus">
                <div class="fixed inset-0 bg-neutral-900/50" @click="modalHapus = false"></div>
                <form method="POST" action="{{ route('profil-pelapor.destroy') }}"
                      class="relative w-full max-w-md space-y-4 rounded-xl bg-white p-6 text-left shadow-lg">
                    @csrf
                    @method('DELETE')
                    <h3 id="judul-modal-hapus" class="text-base font-bold text-neutral-900">Hapus akun secara permanen?</h3>
                    <p class="text-sm leading-relaxed text-neutral-600">
                        Tindakan ini tidak bisa dibatalkan. Masukkan kata sandi untuk melanjutkan.
                    </p>
                    <div>
                        <label for="password_hapus" class="mb-1.5 block text-sm font-semibold text-neutral-700">Kata sandi</label>
                        <input type="password" id="password_hapus" name="password" required
                               autocomplete="current-password" x-ref="passwordHapus"
                               class="w-full rounded-xl border border-neutral-300 px-4 py-2.5 text-sm text-neutral-900 outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-200">
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                        <button type="button" @click="modalHapus = false"
                                class="rounded-xl border border-neutral-300 px-4 py-2.5 text-sm font-medium text-neutral-700 hover:bg-neutral-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700">
                            Ya, hapus akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkboxAnonim = document.getElementById('preferensi_anonim');
        const navbarName = document.getElementById('navbar-user-name');
        const aliasInput = document.getElementById('alias');

        if (!checkboxAnonim || !navbarName) return;

        function syncNavbarName() {
            const currentAlias = aliasInput && aliasInput.value.trim() !== ''
                ? aliasInput.value.trim()
                : navbarName.dataset.realName;

            navbarName.textContent = checkboxAnonim.checked ? 'Anonim' : currentAlias;
        }

        syncNavbarName();
        checkboxAnonim.addEventListener('change', syncNavbarName);
        if (aliasInput) {
            aliasInput.addEventListener('input', syncNavbarName);
        }
    });
</script>
@endsection