<?php

namespace App\Services;

use App\Models\LaporanKasus;
use App\Models\StatusKasus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menghubungkan keputusan Admin (FR-15) ke CaseApprovalService, lalu memberi tahu
 * Pelapor dan petugas. Isi kasus tidak dicantumkan di notifikasi.
 */
class AlurStatusLaporanService
{
    public function __construct(
        private readonly CaseApprovalService $persetujuan,
        private readonly NotifikasiService $notifikasi,
    ) {}

    public function ubah(LaporanKasus $laporan, string $statusTujuan, User $pelaku, ?string $catatan = null, ?int $petugasId = null): void
    {
        $statusId = StatusKasus::query()->where('nama_status', $statusTujuan)->value('status_id')
            ?? throw new RuntimeException("Status {$statusTujuan} belum tersedia di master status kasus.");
        $statusAwal = $laporan->statusKasus?->nama_status;

        // Laporan yang sudah punya penugasan memakai petugas yang sama bila tidak dipilih ulang.
        $petugasId ??= $laporan->penangananKasus()->value('petugas_id');

        $this->persetujuan->transitionStatus($laporan->laporan_id, (int) $statusId, $pelaku->user_id, $catatan, $petugasId);

        // Notifikasi dikirim setelah seluruh transaksi berhasil tersimpan.
        DB::afterCommit(fn () => $this->beriTahu($laporan->fresh(), $statusAwal, $statusTujuan, $catatan, $pelaku));
    }

    private function beriTahu(LaporanKasus $laporan, ?string $statusAwal, string $statusTujuan, ?string $catatan, User $pelaku): void
    {
        $kode = $laporan->kode_laporan;
        $tindakLanjut = $statusAwal === $statusTujuan;

        if ($laporan->user_id !== null && ! $tindakLanjut) {
            $pesan = match ($statusTujuan) {
                'Proses' => "Laporan {$kode} sudah diverifikasi dan sedang ditangani petugas pendamping.",
                'Selesai' => "Penanganan laporan {$kode} telah dinyatakan selesai.",
                default => "Laporan {$kode} belum dapat diproses. Alasan: {$catatan}",
            };
            $this->notifikasi->kirim($laporan->user_id, 'Status laporan Anda berubah', $pesan, 'status_kasus');
        }

        $petugasId = $laporan->penangananKasus()->value('petugas_id');
        if ($petugasId !== null && (int) $petugasId !== (int) $pelaku->user_id) {
            [$judul, $pesan] = match (true) {
                $tindakLanjut => ['Kasus perlu tindak lanjut', "Admin meminta tindak lanjut untuk kasus {$kode}. Lihat catatannya di log penanganan."],
                $statusTujuan === 'Selesai' => ['Kasus selesai', "Penyelesaian kasus {$kode} telah disetujui Admin."],
                default => ['Kasus baru ditugaskan', "Anda ditugaskan menangani kasus {$kode}."],
            };
            $this->notifikasi->kirim((int) $petugasId, $judul, $pesan, 'penugasan_kasus');
        }
    }
}
