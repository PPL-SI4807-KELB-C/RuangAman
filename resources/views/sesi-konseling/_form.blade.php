@php
    $isEdit = $sesi->exists;
@endphp

<div class="space-y-5">
    @if ($isEdit)
        <div class="rounded bg-white p-4 ring-1 ring-inset ring-neutral-300/70">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600">Laporan Kasus &amp; Konselor Terkait</p>
            <p class="mt-1 text-sm font-semibold text-neutral-900">
                {{ $sesi->laporanKasus?->kode_laporan ?? '-' }} &mdash; {{ $sesi->laporanKasus?->judul ?? 'Laporan tidak ditemukan' }}
            </p>
            <p class="mt-0.5 text-xs text-neutral-600">
                Konselor: {{ $sesi->konselor?->nama ?? '-' }}
                @if ($jadwalInfo)
                    &bull; Jadwal: {{ \Illuminate\Support\Carbon::parse($jadwalInfo->tanggal)->translatedFormat('d M Y') }}
                    ({{ substr((string) $jadwalInfo->waktu_mulai, 0, 5) }}&ndash;{{ substr((string) $jadwalInfo->waktu_selesai, 0, 5) }} WIB)
                @else
                    &bull; Tanpa tautan jadwal konseling
                @endif
            </p>
        </div>
    @else
        @if (empty($laporanOptions))
            <x-alert variant="warning" title="Belum ada laporan kasus yang tersedia">
                Belum ada laporan kasus yang ditugaskan kepada Anda untuk dicatat sesi konselingnya.
            </x-alert>
        @else
            <x-select
                name="laporan_id"
                label="Laporan Kasus Terkait"
                :options="$laporanOptions"
                :value="$sesi->laporan_id"
                placeholder="Pilih laporan kasus"
                helper="Menampilkan laporan kasus yang ditugaskan untuk pendampingan."
                :error="$errors->first('laporan_id')"
                required
            />
        @endif

        @if ($isAdmin)
            <x-select
                name="konselor_id"
                label="Konselor Penangan"
                :options="$konselorOptions"
                :value="$sesi->konselor_id"
                placeholder="Pilih konselor aktif"
                :error="$errors->first('konselor_id')"
                required
            />
        @endif

        <div>
            <label for="jadwal_id" class="mb-1.5 block text-xs font-semibold text-neutral-800">
                Jadwal Konseling (Opsional)
            </label>
            <select
                name="jadwal_id"
                id="jadwal_id"
                class="block w-full rounded bg-white px-3.5 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
            >
                <option value="">-- Tanpa tautan jadwal konseling --</option>
                @foreach ($jadwalOptions as $id => $label)
                    <option value="{{ $id }}" @selected(old('jadwal_id', $sesi->jadwal_id) == $id)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1.5 text-[11px] leading-relaxed text-neutral-600">
                Opsional. Hanya menampilkan jadwal berstatus dipesan yang tanggalnya hari ini atau sudah lewat dan belum memiliki catatan sesi.
            </p>
            @if ($errors->has('jadwal_id'))
                <p class="mt-1.5 text-[11px] text-safety-rose">{{ $errors->first('jadwal_id') }}</p>
            @endif
        </div>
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
