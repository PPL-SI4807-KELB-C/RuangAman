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
        <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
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

    {{-- Pencarian penerima: saring daftar pengguna aktif tanpa harus scroll. --}}
    @php($errorPengguna = $errors->first('target_user_id'))
    <div
        x-show="target === 'user'"
        x-cloak
        x-data="{
            users: @js($userOptions),
            dipilih: @js(old('target_user_id', $notifikasiSistem->target_user_id)),
            q: '',
            open: false,
            aktif: 0,
            get hasil() {
                const kata = this.q.trim().toLowerCase();
                const cocok = kata === ''
                    ? this.users
                    : this.users.filter(u => `${u.nama} ${u.email} ${u.role}`.toLowerCase().includes(kata));
                return cocok.slice(0, 10);
            },
            get terpilih() {
                return this.users.find(u => String(u.id) === String(this.dipilih)) ?? null;
            },
            pilih(user) {
                this.dipilih = user.id;
                this.q = '';
                this.open = false;
            },
            ganti() {
                this.dipilih = null;
                this.$nextTick(() => { this.$refs.cari.focus(); this.open = true; });
            },
        }"
    >
        <label for="cari_pengguna" class="mb-1.5 block text-xs font-semibold text-neutral-800">
            Pengguna Penerima <span class="text-safety-rose" aria-hidden="true">*</span>
        </label>

        <input type="hidden" name="target_user_id" :value="dipilih ?? ''">

        <div x-show="terpilih" class="flex items-center justify-between gap-3 rounded-lg border border-neutral-900 bg-surface p-3.5">
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-neutral-900">
                    <span x-text="terpilih?.nama"></span>
                    <span class="font-normal text-neutral-600">— <span x-text="terpilih?.role"></span></span>
                </p>
                <p class="truncate text-[11px] text-neutral-600" x-text="terpilih?.email"></p>
            </div>
            <button type="button" @click="ganti()" class="shrink-0 text-xs font-medium text-neutral-700 hover:text-neutral-900 hover:underline">
                Ganti
            </button>
        </div>

        <div x-show="!terpilih" class="relative" @click.outside="open = false">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex h-[42px] items-center pl-3">
                <svg class="h-4 w-4 text-neutral-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                </svg>
            </div>
            <input
                type="text"
                id="cari_pengguna"
                x-ref="cari"
                x-model="q"
                autocomplete="off"
                placeholder="Cari nama, email, atau role..."
                role="combobox"
                aria-autocomplete="list"
                aria-controls="daftar_pengguna"
                :aria-expanded="open.toString()"
                aria-invalid="{{ $errorPengguna ? 'true' : 'false' }}"
                @if ($errorPengguna) aria-describedby="target_user_id-error" @endif
                @focus="open = true"
                @input="open = true; aktif = 0"
                @keydown.arrow-down.prevent="open = true; aktif = Math.min(aktif + 1, hasil.length - 1)"
                @keydown.arrow-up.prevent="aktif = Math.max(aktif - 1, 0)"
                @keydown.enter.prevent="hasil[aktif] && pilih(hasil[aktif])"
                @keydown.escape="open = false"
                class="block w-full rounded bg-white py-2.5 pl-9 pr-3 text-sm text-neutral-900 ring-1 ring-inset transition placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 {{ $errorPengguna ? 'ring-safety-rose focus-visible:ring-safety-rose' : 'ring-line-strong focus-visible:ring-neutral-900' }}"
            >

            <ul
                id="daftar_pengguna"
                x-show="open"
                role="listbox"
                class="mt-1 max-h-72 w-full overflow-y-auto rounded-lg border border-neutral-200 bg-white py-1 shadow-sm"
            >
                <template x-for="(user, i) in hasil" :key="user.id">
                    <li
                        role="option"
                        :aria-selected="(i === aktif).toString()"
                        @mousedown.prevent="pilih(user)"
                        @mouseenter="aktif = i"
                        :class="i === aktif ? 'bg-neutral-50' : ''"
                        class="cursor-pointer px-3.5 py-2"
                    >
                        <p class="text-sm font-medium text-neutral-900">
                            <span x-text="user.nama"></span>
                            <span class="font-normal text-neutral-600">— <span x-text="user.role"></span></span>
                        </p>
                        <p class="text-[11px] text-neutral-600" x-text="user.email"></p>
                    </li>
                </template>
                <li x-show="hasil.length === 0" class="px-3.5 py-2 text-xs text-neutral-600">
                    Tidak ada pengguna aktif yang cocok.
                </li>
            </ul>
        </div>

        @if ($errorPengguna)
            <p id="target_user_id-error" class="mt-1.5 text-[11px] text-safety-rose">{{ $errorPengguna }}</p>
        @else
            <p class="mt-1.5 text-[11px] leading-relaxed text-neutral-600">
                Ketik untuk mencari; maksimal 10 hasil teratas ditampilkan. Hanya akun aktif yang dapat menerima notifikasi.
            </p>
        @endif
    </div>

    <div x-show="target === 'kegiatan'" x-cloak class="space-y-5">
        <x-select
            name="target_kegiatan_id"
            label="Kegiatan"
            :options="$kegiatanOptions"
            :value="$notifikasiSistem->target_kegiatan_id"
            placeholder="Pilih seminar/webinar"
            helper="Hanya peserta kegiatan ini yang menerima notifikasi. Pendaftaran yang dibatalkan tidak ikut."
            :error="$errors->first('target_kegiatan_id')"
            x-bind:required="target === 'kegiatan'"
        />

        <x-select
            name="target_status_peserta"
            label="Kelompok Peserta"
            :options="$pesertaOptions"
            :value="$notifikasiSistem->target_status_peserta ?? 'terdaftar'"
            helper="Contoh: kirim sertifikat ke yang hadir, atau tautan rekaman ke yang tidak hadir. Kehadiran diverifikasi Admin Kasus di menu Kegiatan."
            :error="$errors->first('target_status_peserta')"
            x-bind:required="target === 'kegiatan'"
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
