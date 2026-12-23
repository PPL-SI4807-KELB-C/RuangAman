<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UbahStatusLaporanRequest;
use App\Models\LaporanKasus;
use App\Models\User;
use App\Services\AlurStatusLaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

/**
 * FR-15: Admin Kasus meninjau laporan masuk dan memutuskan statusnya.
 */
class VerifikasiLaporanController extends Controller
{
    public function show(LaporanKasus $laporan): View
    {
        $laporan->load(['statusKasus', 'user.profilPelapor', 'lampiran', 'penangananKasus.petugas']);

        return view('admin.laporan.show', [
            'title' => 'Tinjau Laporan - RuangAman',
            'laporan' => $laporan,
            'daftarPetugas' => User::query()
                ->whereHas('role', fn ($query) => $query->whereIn('nama_role', ['Admin Kasus', 'Konselor']))
                ->where('status', 'aktif')
                ->with('role')
                ->orderBy('nama_tampilan')
                ->get(),
        ]);
    }

    public function update(UbahStatusLaporanRequest $request, LaporanKasus $laporan, AlurStatusLaporanService $alur): RedirectResponse
    {
        try {
            $alur->ubah(
                $laporan,
                $request->statusTujuan(),
                $request->user(),
                $request->validated('catatan'),
                $request->validated('petugas_id') !== null ? (int) $request->validated('petugas_id') : null,
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $laporan->refresh();
        $pesan = [
            'setujui' => 'Laporan disetujui dan sedang diproses.',
            'tolak' => 'Laporan ditolak dan alasannya tercatat.',
            'selesai' => 'Kasus dinyatakan selesai.',
            'tindak_lanjut' => 'Permintaan tindak lanjut tercatat. Kasus tetap diproses.',
        ][$request->validated('aksi')];

        return ($laporan->penangananKasus !== null
            ? redirect()->route('admin.penanganan-kasus.show', $laporan->penangananKasus)
            : redirect()->route('admin.laporan.show', $laporan))
            ->with('success', $pesan);
    }
}
