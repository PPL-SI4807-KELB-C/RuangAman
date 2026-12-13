@php
    $isEdit = $sesi->exists;
@endphp

<div class="space-y-5">
    @if ($isEdit && $jadwalInfo)
        <div class="rounded bg-white p-4 ring-1 ring-inset ring-neutral-300/70">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600">Jadwal Konseling Terkait</p>
            <p class="mt-1 text-sm font-semibold text-neutral-900">
                {{ \Illuminate\Support\Carbon::parse($jadwalInfo->tanggal)->translatedFormat('d M Y') }}
                &bull; {{ substr((string) $jadwalInfo->waktu_mulai, 0, 5) }}&ndash;{{ substr((string) $jadwalInfo->waktu_selesai, 0, 5) }} WIB
            </p>
            <p class="mt-0.5 text-xs text-neutral-600">
                Konselor: {{ $jadwalInfo->nama_konselor }}
                &bull; Pemesan: {{ $jadwalInfo->alias_pelapor ?: ($jadwalInfo->nama_tampilan_pelapor ?? 'Belum dipesan') }}
                &bull; {{ ucfirst((string) $jadwalInfo->metode) }}
            </p>
        </div>
    @elseif (empty($jadwalOptions))
        <x-alert variant="warning" title="Belum ada jadwal yang dapat dicatat sesinya">
            Seluruh jadwal konseling yang tersedia sudah memiliki catatan sesi, atau belum ada slot jadwal konseling yang dibuat.
        </x-alert>
    @else
        <x-select
            name="jadwal_id"
            label="Jadwal Konseling"
            :options="$jadwalOptions"
            :value="$sesi->jadwal_id"
            placeholder="Pilih jadwal konseling"
            helper="Hanya menampilkan jadwal konseling yang belum memiliki catatan sesi."
            :error="$errors->first('jadwal_id')"
            required
        />
    @endif

    <x-textarea
        name="catatan"
        label="Catatan Pelaksanaan Sesi"
        :value="$sesi->catatan"
        rows="5"
        placeholder="Ringkasan jalannya sesi konseling, kondisi psikologis penyintas, dan hal penting yang dibahas..."
        helper="Bersifat rahasia dan hanya dapat diakses oleh Admin Kasus serta konselor penangan."
        :error="$errors->first('catatan')"
        required
    />

    <x-textarea
        name="hasil"
        label="Rekomendasi &amp; Hasil Tindak Lanjut"
        :value="$sesi->hasil"
        rows="4"
        placeholder="Rekomendasi langkah pemulihan, rujukan layanan lanjutan, atau jadwal sesi berikutnya..."
        :error="$errors->first('hasil')"
        required
    />
</div>
