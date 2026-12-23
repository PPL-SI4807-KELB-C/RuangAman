{{-- FR-15: formulir keputusan Admin sesuai status laporan saat ini. --}}
@php
    $statusLaporan = $laporan->statusKasus?->nama_status ?? 'Pending';
    $aksiLama = old('aksi');
    $urlStatus = route('admin.laporan.status', $laporan);
@endphp

@if (in_array($statusLaporan, ['Pending', 'Proses'], true))
    <x-card>
        <h2 class="text-sm font-semibold text-neutral-900">Keputusan Admin</h2>
        <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
            @if ($statusLaporan === 'Pending')
                <form method="POST" action="{{ $urlStatus }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="aksi" value="setujui">
                    <p class="text-xs leading-relaxed text-neutral-600">Setujui bila laporan layak ditangani. Status menjadi <strong>Proses</strong>.</p>
                    @if ($laporan->penangananKasus === null)
                        <x-select
                            name="petugas_id"
                            id="setujui_petugas"
                            label="Petugas / Konselor"
                            :options="$daftarPetugas->mapWithKeys(fn ($p) => [$p->user_id => $p->nama_tampilan.' ('.($p->role?->nama_role ?? '-').')'])->all()"
                            :value="old('petugas_id')"
                            placeholder="Pilih petugas"
                            :error="$errors->first('petugas_id')"
                            required
                        />
                    @endif
                    <x-textarea name="catatan" id="setujui_catatan" label="Arahan untuk petugas (opsional)" rows="3" :value="$aksiLama === 'setujui' ? old('catatan') : null" :error="$aksiLama === 'setujui' ? $errors->first('catatan') : null" />
                    <x-button type="submit" variant="primary">Setujui laporan</x-button>
                </form>
                <form method="POST" action="{{ $urlStatus }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="aksi" value="tolak">
                    <p class="text-xs leading-relaxed text-neutral-600">Tolak bila laporan tidak dapat diproses. Pelapor menerima alasannya lewat notifikasi.</p>
                    <x-textarea name="catatan" id="tolak_catatan" label="Alasan penolakan" rows="3" :value="$aksiLama === 'tolak' ? old('catatan') : null" :error="$aksiLama === 'tolak' ? $errors->first('catatan') : null" required />
                    <x-button type="submit" variant="outline-danger">Tolak laporan</x-button>
                </form>
            @else
                @if ($laporan->penangananKasus !== null)
                    <form method="POST" action="{{ $urlStatus }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="aksi" value="selesai">
                        <p class="text-xs leading-relaxed text-neutral-600">Setujui penyelesaian bila penanganan sudah tuntas. Status menjadi <strong>Selesai</strong> dan tidak dapat diubah lagi.</p>
                        <x-textarea name="catatan" id="selesai_catatan" label="Catatan penutup (opsional)" rows="3" :value="$aksiLama === 'selesai' ? old('catatan') : null" :error="$aksiLama === 'selesai' ? $errors->first('catatan') : null" />
                        <x-button type="submit" variant="primary">Setujui penyelesaian</x-button>
                    </form>
                    <form method="POST" action="{{ $urlStatus }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="aksi" value="tindak_lanjut">
                        <p class="text-xs leading-relaxed text-neutral-600">Minta tindak lanjut bila penanganan belum cukup. Status tetap <strong>Proses</strong>.</p>
                        <x-textarea name="catatan" id="tindak_lanjut_catatan" label="Catatan tindak lanjut" rows="3" :value="$aksiLama === 'tindak_lanjut' ? old('catatan') : null" :error="$aksiLama === 'tindak_lanjut' ? $errors->first('catatan') : null" required />
                        <x-button type="submit" variant="secondary">Minta tindak lanjut</x-button>
                    </form>
                @else
                    <p class="text-xs leading-relaxed text-neutral-600 md:col-span-2">
                        Kasus ini belum memiliki petugas.
                        <a href="{{ route('admin.penanganan-kasus.create') }}" class="font-medium text-neutral-900 underline">Tugaskan petugas</a> sebelum menyelesaikannya.
                    </p>
                @endif
            @endif
        </div>
    </x-card>
@endif
