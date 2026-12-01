@php
    $isEdit = $jadwal->exists;
    $waktuMulaiValue = $jadwal->waktu_mulai ? substr((string) $jadwal->waktu_mulai, 0, 5) : '';
    $waktuSelesaiValue = $jadwal->waktu_selesai ? substr((string) $jadwal->waktu_selesai, 0, 5) : '';
    $tanggalValue = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : '';
@endphp

<div class="space-y-5">
    <div class="rounded bg-white p-4 ring-1 ring-inset ring-neutral-300/70">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-600">Profil Konselor</p>
        <p class="mt-1 text-sm font-semibold text-neutral-900">{{ $konselor->nama }}</p>
        <p class="mt-0.5 text-xs text-neutral-600">{{ $konselor->spesialisasi }}</p>
        <div class="mt-2">
            <x-badge :variant="$konselor->statusBadgeVariant()">{{ $konselor->statusLabel() }}</x-badge>
        </div>
    </div>

    @if (! $isEdit && ! $konselor->bisaMenerimaJadwal())
        <x-alert variant="warning" title="Status konselor tidak aktif">
            Status ketersediaan Anda saat ini adalah <strong>{{ $konselor->statusLabel() }}</strong> sehingga tidak dapat membuka slot jadwal baru.
            Hubungi Admin Kasus bila status perlu diperbarui menjadi Aktif.
        </x-alert>
    @endif

    @if ($isEdit && $jadwal->user_id !== null)
        <x-alert variant="info" title="Slot sudah dipesan pelapor">
            Slot ini sedang dipesan oleh <span class="font-semibold">{{ $jadwal->namaPemesan() }}</span>.
        </x-alert>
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
                :error="$errors->first('status')"
                required
            />
        @endif
    </div>

    <x-input
        name="lokasi_atau_tautan"
        label="Lokasi Tatap Muka / Tautan Pertemuan Online"
        :value="$jadwal->lokasi_atau_tautan"
        placeholder="Contoh: https://meet.ruangaman.test/sesi-anda atau Ruang Konseling B"
        helper="Opsional saat pembukaan slot. Hanya ditampilkan kepada pelapor yang memesan slot ini."
        :error="$errors->first('lokasi_atau_tautan')"
    />
</div>
