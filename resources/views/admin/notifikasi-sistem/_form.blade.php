@php
    $waktuKirimAwal = old('waktu_kirim', $notifikasiSistem->exists && $notifikasiSistem->jadwal_kirim ? 'terjadwal' : 'sekarang');
@endphp

<div
    class="space-y-5"
    x-data="{ target: @js(old('target', $notifikasiSistem->target ?? 'semua')), waktu: @js($waktuKirimAwal) }"
>
    <x-input
        name="judul"
        label="Judul Notifikasi"
        :value="$notifikasiSistem->judul"
        placeholder="Contoh: Pemeliharaan sistem pada Sabtu malam"
        :error="$errors->first('judul')"
        required
    />

    <x-textarea
        name="pesan"
        label="Isi Pesan"
        :value="$notifikasiSistem->pesan"
        rows="6"
        placeholder="Tulis pesan singkat. Hindari menyertakan detail kasus atau identitas pelapor."
        helper="Pesan tampil di kotak notifikasi penerima. Jangan cantumkan data sensitif."
        :error="$errors->first('pesan')"
        required
    />

    <fieldset>
        <legend class="block text-xs font-semibold text-neutral-800">
            Target Penerima <span class="text-safety-rose" aria-hidden="true">*</span>
        </legend>
        <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ($targetOptions as $nilai => $label)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border bg-white p-3.5 text-sm font-medium text-neutral-800 transition-colors hover:bg-neutral-50 has-[:checked]:border-neutral-900 has-[:checked]:bg-surface has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-neutral-900 {{ $errors->has('target') ? 'border-safety-rose' : 'border-neutral-300/70' }}">
                    <input type="radio" name="target" value="{{ $nilai }}" x-model="target" class="h-4 w-4 shrink-0 border-line-strong text-neutral-900 focus:ring-0 focus:ring-offset-0" required>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @error('target')
            <p class="mt-1.5 text-[11px] text-safety-rose">{{ $message }}</p>
        @enderror
    </fieldset>

    <div x-show="target === 'user'" x-cloak>
        <x-select
            name="target_user_id"
            label="Pengguna Penerima"
            :options="$userOptions"
            :value="$notifikasiSistem->target_user_id"
            placeholder="Pilih pengguna aktif"
            helper="Hanya akun berstatus aktif yang dapat menerima notifikasi."
            :error="$errors->first('target_user_id')"
            x-bind:required="target === 'user'"
        />
    </div>

    <div x-show="target === 'role'" x-cloak>
        <x-select
            name="target_role_id"
            label="Role Penerima"
            :options="$roleOptions"
            :value="$notifikasiSistem->target_role_id"
            placeholder="Pilih role"
            helper="Semua akun aktif dengan role ini akan menerima notifikasi."
            :error="$errors->first('target_role_id')"
            x-bind:required="target === 'role'"
        />
    </div>

    <fieldset>
        <legend class="block text-xs font-semibold text-neutral-800">
            Waktu Pengiriman <span class="text-safety-rose" aria-hidden="true">*</span>
        </legend>
        <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($waktuKirimOptions as $nilai => $label)
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border bg-white p-3.5 text-sm font-medium text-neutral-800 transition-colors hover:bg-neutral-50 has-[:checked]:border-neutral-900 has-[:checked]:bg-surface has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-neutral-900 {{ $errors->has('waktu_kirim') ? 'border-safety-rose' : 'border-neutral-300/70' }}">
                    <input type="radio" name="waktu_kirim" value="{{ $nilai }}" x-model="waktu" class="h-4 w-4 shrink-0 border-line-strong text-neutral-900 focus:ring-0 focus:ring-offset-0" required>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        @error('waktu_kirim')
            <p class="mt-1.5 text-[11px] text-safety-rose">{{ $message }}</p>
        @enderror
    </fieldset>

    <div x-show="waktu === 'terjadwal'" x-cloak>
        <x-input
            name="jadwal_kirim"
            label="Jadwal Kirim"
            type="datetime-local"
            :value="$notifikasiSistem->jadwal_kirim?->format('Y-m-d\TH:i')"
            helper="Notifikasi dikirim otomatis ke penerima saat waktu ini tiba (WIB). Selama belum terkirim, notifikasi masih dapat diubah."
            :error="$errors->first('jadwal_kirim')"
            x-bind:required="waktu === 'terjadwal'"
        />
    </div>
</div>
