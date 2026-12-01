@php
    $isEdit = $jadwal->exists;
    $waktuMulaiValue = $jadwal->waktu_mulai ? substr((string) $jadwal->waktu_mulai, 0, 5) : '';
    $waktuSelesaiValue = $jadwal->waktu_selesai ? substr((string) $jadwal->waktu_selesai, 0, 5) : '';
    $tanggalValue = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : '';
@endphp

<div class="space-y-5">
    @if ($isEdit && $jadwal->user_id !== null)
        <x-alert variant="info" title="Slot sudah dipesan pelapor">
            Slot ini sedang dipesan oleh <span class="font-semibold">{{ $jadwal->namaPemesan() }}</span>.
            Perubahan jam, metode, atau lokasi akan langsung terlihat pada halaman Jadwal Konseling Saya milik pelapor.
        </x-alert>
    @endif

    @if (empty($konselorOptions))
        <x-alert variant="warning" title="Belum ada konselor berstatus Aktif">
            Slot jadwal baru hanya dapat dibuat untuk konselor berstatus Aktif.
            Periksa status konselor pada menu Data Konselor terlebih dahulu.
        </x-alert>
    @else
        <x-select
            name="konselor_id"
            label="Konselor / Psikolog Pendamping"
            :options="$konselorOptions"
            :value="$jadwal->konselor_id"
            placeholder="Pilih konselor aktif"
            helper="Hanya konselor berstatus aktif yang dapat menerima slot jadwal konseling baru."
            :error="$errors->first('konselor_id')"
            required
        />
    @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <x-input
            type="date"
            name="tanggal"
            label="Tanggal Sesi"
            :value="$tanggalValue"
            :error="$errors->first('tanggal')"
            required
        />

        <x-input
            type="time"
            name="waktu_mulai"
            label="Waktu Mulai"
            :value="$waktuMulaiValue"
            :error="$errors->first('waktu_mulai')"
            required
        />

        <x-input
            type="time"
            name="waktu_selesai"
            label="Waktu Selesai"
            :value="$waktuSelesaiValue"
            :error="$errors->first('waktu_selesai')"
            required
        />
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-select
            name="metode"
            label="Metode Layanan"
            :options="$metodeOptions"
            :value="$jadwal->metode"
            :error="$errors->first('metode')"
            required
        />

        @if ($isEdit)
            <x-select
                name="status"
                label="Status Slot"
                :options="$statusOptions"
                :value="$jadwal->status"
                helper="Gunakan aksi Batalkan atau Tandai Selesai pada halaman detail untuk perubahan status standar."
                :error="$errors->first('status')"
                required
            />
        @endif
    </div>

    <x-input
        name="lokasi_atau_tautan"
        label="Lokasi Tatap Muka / Tautan Pertemuan Online"
        :value="$jadwal->lokasi_atau_tautan"
        placeholder="Contoh: https://meet.ruangaman.test/sesi-01 atau Ruang Konseling A, Lt. 2"
        helper="Opsional saat pembukaan slot. Informasi ini hanya ditampilkan kepada pelapor yang memesan slot."
        :error="$errors->first('lokasi_atau_tautan')"
    />
</div>
