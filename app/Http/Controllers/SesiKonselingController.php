<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSesiKonselingRequest;
use App\Http\Requests\UpdateSesiKonselingRequest;
use App\Models\Konselor;
use App\Models\LaporanKasus;
use App\Models\PenangananKasus;
use App\Models\SesiKonseling;
use App\Services\SesiKonselingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SesiKonselingController extends Controller
{
    public function __construct(
        private readonly SesiKonselingService $sesiService
    ) {}

    /**
     * Menampilkan daftar riwayat & catatan sesi konseling, termasuk filter per laporan.
     * Admin Kasus melihat semua sesi; Konselor hanya melihat sesi untuk kasus yang ditugaskan kepadanya.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SesiKonseling::class);

        $user = $request->user();
        $search = trim((string) $request->input('search', ''));
        $konselorId = (string) $request->input('konselor_id', '');
        $laporanId = (string) $request->input('laporan_id', '');

        $laporanDitugaskanIds = $user->isAdminKasus()
            ? null
            : PenangananKasus::query()
                ->where('petugas_id', $user->user_id)
                ->pluck('laporan_id');

        $sesiList = SesiKonseling::query()
            ->with([
                'laporanKasus:laporan_id,kode_laporan,judul,kategori_kekerasan',
                'konselor:konselor_id,nama,spesialisasi',
                'jadwalKonseling:jadwal_id,tanggal,waktu_mulai,waktu_selesai,metode,user_id',
                'jadwalKonseling.pelapor:user_id,nama_tampilan',
                'jadwalKonseling.pelapor.profilPelapor:profil_id,user_id,alias',
            ])
            ->when(! $user->isAdminKasus(), function ($query) use ($laporanDitugaskanIds): void {
                $query->whereIn('laporan_id', $laporanDitugaskanIds);
            })
            ->when($user->isAdminKasus() && $konselorId !== '' && ctype_digit($konselorId), function ($query) use ($konselorId): void {
                $query->where('konselor_id', (int) $konselorId);
            })
            ->when($laporanId !== '' && ctype_digit($laporanId), function ($query) use ($laporanId): void {
                $query->where('laporan_id', (int) $laporanId);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('catatan', 'like', "%{$search}%")
                        ->orWhere('hasil', 'like', "%{$search}%")
                        ->orWhereHas('konselor', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('laporanKasus', function ($q) use ($search): void {
                            $q->where('kode_laporan', 'like', "%{$search}%")
                                ->orWhere('judul', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $konselorOptions = $user->isAdminKasus()
            ? Konselor::query()->orderBy('nama')->pluck('nama', 'konselor_id')->all()
            : [];

        $laporanOptions = LaporanKasus::query()
            ->when(! $user->isAdminKasus(), fn ($q) => $q->whereIn('laporan_id', $laporanDitugaskanIds))
            ->orderByDesc('created_at')
            ->get(['laporan_id', 'kode_laporan', 'judul'])
            ->mapWithKeys(fn (LaporanKasus $l) => [
                $l->laporan_id => "{$l->kode_laporan} — {$l->judul}",
            ])
            ->all();

        return view('sesi-konseling.index', [
            'title' => 'Manajemen Sesi Konseling - RuangAman',
            'sesiList' => $sesiList,
            'search' => $search,
            'selectedKonselorId' => $konselorId,
            'selectedLaporanId' => $laporanId,
            'konselorOptions' => $konselorOptions,
            'laporanOptions' => $laporanOptions,
            'isAdmin' => $user->isAdminKasus(),
        ]);
    }

    /**
     * Menampilkan formulir pencatatan sesi konseling baru.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', SesiKonseling::class);

        $user = $request->user();
        $konselor = $user->isAdminKasus() ? null : $user->konselor;

        $laporanDitugaskanIds = $user->isAdminKasus()
            ? null
            : PenangananKasus::query()
                ->where('petugas_id', $user->user_id)
                ->pluck('laporan_id');

        $laporanOptions = LaporanKasus::query()
            ->when(! $user->isAdminKasus(), fn ($q) => $q->whereIn('laporan_id', $laporanDitugaskanIds))
            ->orderByDesc('created_at')
            ->get(['laporan_id', 'kode_laporan', 'judul'])
            ->mapWithKeys(fn (LaporanKasus $l) => [
                $l->laporan_id => "{$l->kode_laporan} — {$l->judul}",
            ])
            ->all();

        $konselorOptions = $user->isAdminKasus()
            ? Konselor::query()->aktif()->orderBy('nama')->pluck('nama', 'konselor_id')->all()
            : [];

        $jadwalOptions = $this->sesiService
            ->jadwalBelumBersesi($konselor)
            ->mapWithKeys(function ($row): array {
                $tgl = \Illuminate\Support\Carbon::parse($row->tanggal)->translatedFormat('d M Y');
                $jam = substr((string) $row->waktu_mulai, 0, 5).'–'.substr((string) $row->waktu_selesai, 0, 5).' WIB';
                $pemesan = $row->alias_pelapor ?: ($row->nama_tampilan_pelapor ?? 'Pelapor');

                return [
                    $row->jadwal_id => "{$tgl} ({$jam}) · {$row->nama_konselor} · {$pemesan} [".ucfirst((string) $row->metode).']',
                ];
            })
            ->all();

        return view('sesi-konseling.create', [
            'title' => 'Catat Sesi Konseling - RuangAman',
            'sesi' => new SesiKonseling(),
            'laporanOptions' => $laporanOptions,
            'konselorOptions' => $konselorOptions,
            'jadwalOptions' => $jadwalOptions,
            'isAdmin' => $user->isAdminKasus(),
        ]);
    }

    /**
     * Menyimpan catatan sesi konseling baru.
     */
    public function store(StoreSesiKonselingRequest $request): RedirectResponse
    {
        $this->authorize('create', SesiKonseling::class);

        try {
            $sesi = $this->sesiService->buat($request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('sesi-konseling.show', $sesi)
            ->with('success', 'Catatan sesi konseling berhasil disimpan.');
    }

    /**
     * Menampilkan detail catatan dan rekomendasi hasil sesi konseling.
     */
    public function show(SesiKonseling $sesiKonseling): View
    {
        $this->authorize('view', $sesiKonseling);

        $sesiKonseling->load([
            'laporanKasus:laporan_id,kode_laporan,judul,kategori_kekerasan',
            'konselor:konselor_id,nama,spesialisasi',
        ]);

        return view('sesi-konseling.show', [
            'title' => 'Detail Sesi Konseling - RuangAman',
            'sesi' => $sesiKonseling,
            'jadwalInfo' => $sesiKonseling->jadwalInfo(),
        ]);
    }

    /**
     * Menampilkan formulir ubah catatan & hasil sesi konseling.
     */
    public function edit(SesiKonseling $sesiKonseling): View
    {
        $this->authorize('update', $sesiKonseling);

        $sesiKonseling->load([
            'laporanKasus:laporan_id,kode_laporan,judul',
            'konselor:konselor_id,nama,spesialisasi',
        ]);

        return view('sesi-konseling.edit', [
            'title' => 'Ubah Catatan Sesi Konseling - RuangAman',
            'sesi' => $sesiKonseling,
            'jadwalInfo' => $sesiKonseling->jadwalInfo(),
            'isAdmin' => request()->user()->isAdminKasus(),
        ]);
    }

    /**
     * Memperbarui catatan & rekomendasi hasil sesi konseling.
     */
    public function update(UpdateSesiKonselingRequest $request, SesiKonseling $sesiKonseling): RedirectResponse
    {
        $this->authorize('update', $sesiKonseling);

        $updated = $this->sesiService->perbarui($sesiKonseling, $request->validated());

        return redirect()
            ->route('sesi-konseling.show', $updated)
            ->with('success', 'Catatan sesi konseling berhasil diperbarui.');
    }

    /**
     * Menghapus (soft delete) catatan sesi konseling.
     */
    public function destroy(SesiKonseling $sesiKonseling): RedirectResponse
    {
        $this->authorize('delete', $sesiKonseling);

        $this->sesiService->hapus($sesiKonseling);

        return redirect()
            ->route('sesi-konseling.index')
            ->with('success', 'Catatan sesi konseling berhasil dihapus.');
    }
}
