<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJadwalKonselingRequest;
use App\Http\Requests\UpdateJadwalKonselingRequest;
use App\Models\JadwalKonseling;
use App\Models\Konselor;
use App\Services\JadwalKonselingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalKonselingController extends Controller
{
    public function __construct(
        private readonly JadwalKonselingService $jadwalService
    ) {}

    /**
     * Menampilkan daftar seluruh slot jadwal konseling beserta filter dan pencarian.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', JadwalKonseling::class);

        $search = trim((string) $request->input('search', ''));
        $konselorId = (string) $request->input('konselor_id', '');
        $status = trim((string) $request->input('status', ''));
        $metode = trim((string) $request->input('metode', ''));
        $tanggal = trim((string) $request->input('tanggal', ''));

        $jadwalList = JadwalKonseling::query()
            ->with([
                'konselor:konselor_id,nama,spesialisasi,status',
                'pelapor:user_id,nama_tampilan',
                'pelapor.profilPelapor:profil_id,user_id,alias',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('lokasi_atau_tautan', 'like', "%{$search}%")
                        ->orWhereHas('konselor', function ($kQuery) use ($search): void {
                            $kQuery->where('nama', 'like', "%{$search}%")
                                ->orWhere('spesialisasi', 'like', "%{$search}%");
                        });
                });
            })
            ->when($konselorId !== '' && ctype_digit($konselorId), function ($query) use ($konselorId): void {
                $query->where('konselor_id', (int) $konselorId);
            })
            ->when($status !== '' && array_key_exists($status, JadwalKonseling::STATUS_OPTIONS), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($metode !== '' && array_key_exists($metode, JadwalKonseling::METODE_OPTIONS), function ($query) use ($metode): void {
                $query->where('metode', $metode);
            })
            ->when($tanggal !== '', function ($query) use ($tanggal): void {
                $query->whereDate('tanggal', $tanggal);
            })
            ->orderByDesc('tanggal')
            ->orderBy('waktu_mulai')
            ->paginate(10)
            ->withQueryString();

        $konselorOptions = Konselor::query()
            ->orderBy('nama')
            ->pluck('nama', 'konselor_id')
            ->all();

        $ringkasan = [
            'tersedia' => JadwalKonseling::query()->where('status', JadwalKonseling::STATUS_TERSEDIA)->count(),
            'dipesan' => JadwalKonseling::query()->where('status', JadwalKonseling::STATUS_DIPESAN)->count(),
            'selesai' => JadwalKonseling::query()->where('status', JadwalKonseling::STATUS_SELESAI)->count(),
        ];

        return view('admin.jadwal-konseling.index', [
            'title' => 'Manajemen Jadwal Konseling - RuangAman',
            'jadwalList' => $jadwalList,
            'search' => $search,
            'selectedKonselorId' => $konselorId,
            'selectedStatus' => $status,
            'selectedMetode' => $metode,
            'selectedTanggal' => $tanggal,
            'konselorOptions' => $konselorOptions,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'ringkasan' => $ringkasan,
        ]);
    }

    /**
     * Menampilkan formulir pembuatan slot jadwal konseling baru.
     */
    public function create(): View
    {
        $this->authorize('create', JadwalKonseling::class);

        $konselorOptions = Konselor::query()
            ->aktif()
            ->orderBy('nama')
            ->get(['konselor_id', 'nama', 'spesialisasi'])
            ->mapWithKeys(fn (Konselor $k) => [
                $k->konselor_id => "{$k->nama} ({$k->spesialisasi})",
            ])
            ->all();

        return view('admin.jadwal-konseling.create', [
            'title' => 'Tambah Slot Jadwal Konseling - RuangAman',
            'jadwal' => new JadwalKonseling([
                'metode' => JadwalKonseling::METODE_ONLINE,
                'status' => JadwalKonseling::STATUS_TERSEDIA,
            ]),
            'konselorOptions' => $konselorOptions,
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
        ]);
    }

    /**
     * Menyimpan slot jadwal konseling baru.
     */
    public function store(StoreJadwalKonselingRequest $request): RedirectResponse
    {
        $this->authorize('create', JadwalKonseling::class);

        try {
            $jadwal = $this->jadwalService->buatSlot($request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.jadwal-konseling.show', $jadwal)
            ->with('success', "Slot jadwal konseling tanggal {$jadwal->tanggal->translatedFormat('d M Y')} ({$jadwal->rentangWaktuLabel()}) berhasil ditambahkan.");
    }

    /**
     * Menampilkan detail slot jadwal konseling beserta informasi pemesan (alias).
     */
    public function show(JadwalKonseling $jadwalKonseling): View
    {
        $this->authorize('view', $jadwalKonseling);

        $jadwalKonseling->load([
            'konselor:konselor_id,nama,spesialisasi,status',
            'pelapor:user_id,nama_tampilan',
            'pelapor.profilPelapor:profil_id,user_id,alias',
        ]);

        return view('admin.jadwal-konseling.show', [
            'title' => 'Detail Slot Jadwal Konseling - RuangAman',
            'jadwal' => $jadwalKonseling,
            'hasSesi' => $jadwalKonseling->hasSesiKonseling(),
        ]);
    }

    /**
     * Menampilkan formulir ubah slot jadwal konseling.
     */
    public function edit(JadwalKonseling $jadwalKonseling): View
    {
        $this->authorize('update', $jadwalKonseling);

        $jadwalKonseling->load([
            'konselor:konselor_id,nama,spesialisasi,status',
            'pelapor:user_id,nama_tampilan',
            'pelapor.profilPelapor:profil_id,user_id,alias',
        ]);

        $konselorOptions = Konselor::query()
            ->where(function ($query) use ($jadwalKonseling): void {
                $query->where('status', Konselor::STATUS_AKTIF)
                    ->orWhere('konselor_id', $jadwalKonseling->konselor_id);
            })
            ->orderBy('nama')
            ->get(['konselor_id', 'nama', 'spesialisasi'])
            ->mapWithKeys(fn (Konselor $k) => [
                $k->konselor_id => "{$k->nama} ({$k->spesialisasi})",
            ])
            ->all();

        return view('admin.jadwal-konseling.edit', [
            'title' => 'Ubah Slot Jadwal Konseling - RuangAman',
            'jadwal' => $jadwalKonseling,
            'konselorOptions' => $konselorOptions,
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
        ]);
    }

    /**
     * Memperbarui data slot jadwal konseling.
     */
    public function update(UpdateJadwalKonselingRequest $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->authorize('update', $jadwalKonseling);

        try {
            $updated = $this->jadwalService->perbaruiSlot($jadwalKonseling, $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.jadwal-konseling.show', $updated)
            ->with('success', 'Slot jadwal konseling berhasil diperbarui.');
    }

    /**
     * Membatalkan slot jadwal oleh Admin Kasus.
     */
    public function batalkan(JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->authorize('cancelSlot', $jadwalKonseling);

        try {
            $this->jadwalService->batalkanSlotOlehPetugas($jadwalKonseling);

            return redirect()
                ->route('admin.jadwal-konseling.show', $jadwalKonseling)
                ->with('success', 'Slot jadwal konseling berhasil dibatalkan.');
        } catch (DomainException $e) {
            return redirect()
                ->back(fallback: route('admin.jadwal-konseling.show', $jadwalKonseling))
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menandai slot jadwal yang dipesan sebagai Selesai.
     */
    public function selesai(JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->authorize('completeSlot', $jadwalKonseling);

        try {
            $this->jadwalService->tandaiSelesai($jadwalKonseling);

            return redirect()
                ->route('admin.jadwal-konseling.show', $jadwalKonseling)
                ->with('success', 'Slot jadwal konseling berhasil ditandai selesai.');
        } catch (DomainException $e) {
            return redirect()
                ->back(fallback: route('admin.jadwal-konseling.show', $jadwalKonseling))
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menghapus permanen slot jadwal yang belum dipesan dan belum memiliki sesi konseling.
     */
    public function destroy(JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->authorize('delete', $jadwalKonseling);

        try {
            $this->jadwalService->hapusPermanen($jadwalKonseling);

            return redirect()
                ->route('admin.jadwal-konseling.index')
                ->with('success', 'Slot jadwal konseling berhasil dihapus permanen.');
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.jadwal-konseling.index')
                ->with('error', $e->getMessage());
        }
    }
}
