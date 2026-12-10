<?php

namespace App\Http\Controllers\Konselor;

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
     * Menampilkan daftar slot jadwal konseling milik konselor yang sedang login.
     */
    public function index(Request $request): View
    {
        $konselor = $this->profilMilikUser($request);
        $this->authorize('viewAny', JadwalKonseling::class);

        $status = trim((string) $request->input('status', ''));
        $metode = trim((string) $request->input('metode', ''));
        $tanggal = trim((string) $request->input('tanggal', ''));

        $jadwalList = JadwalKonseling::query()
            ->with([
                'pelapor:user_id,nama_tampilan',
                'pelapor.profilPelapor:profil_id,user_id,alias',
            ])
            ->where('konselor_id', $konselor->konselor_id)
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

        $ringkasan = [
            'tersedia' => JadwalKonseling::query()->where('konselor_id', $konselor->konselor_id)->where('status', JadwalKonseling::STATUS_TERSEDIA)->count(),
            'dipesan' => JadwalKonseling::query()->where('konselor_id', $konselor->konselor_id)->where('status', JadwalKonseling::STATUS_DIPESAN)->count(),
            'selesai' => JadwalKonseling::query()->where('konselor_id', $konselor->konselor_id)->where('status', JadwalKonseling::STATUS_SELESAI)->count(),
        ];

        return view('konselor.jadwal.index', [
            'title' => 'Jadwal Konseling Saya - RuangAman',
            'konselor' => $konselor,
            'jadwalList' => $jadwalList,
            'selectedStatus' => $status,
            'selectedMetode' => $metode,
            'selectedTanggal' => $tanggal,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'ringkasan' => $ringkasan,
        ]);
    }

    /**
     * Menampilkan form buka slot jadwal baru untuk konselor yang sedang login.
     */
    public function create(Request $request): View
    {
        $konselor = $this->profilMilikUser($request);
        $this->authorize('create', JadwalKonseling::class);

        return view('konselor.jadwal.create', [
            'title' => 'Buka Slot Jadwal Konseling - RuangAman',
            'konselor' => $konselor,
            'jadwal' => new JadwalKonseling([
                'konselor_id' => $konselor->konselor_id,
                'metode' => JadwalKonseling::METODE_ONLINE,
                'status' => JadwalKonseling::STATUS_TERSEDIA,
            ]),
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
        ]);
    }

    /**
     * Menyimpan slot jadwal konseling baru milik konselor yang sedang login.
     */
    public function store(StoreJadwalKonselingRequest $request): RedirectResponse
    {
        $konselor = $this->profilMilikUser($request);
        $this->authorize('create', JadwalKonseling::class);

        $data = $request->validated();
        $data['konselor_id'] = $konselor->konselor_id;

        try {
            $jadwal = $this->jadwalService->buatSlot($data);
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('konselor.jadwal.show', $jadwal)
            ->with('success', "Slot jadwal tanggal {$jadwal->tanggal->translatedFormat('d M Y')} ({$jadwal->rentangWaktuLabel()}) berhasil dibuka.");
    }

    /**
     * Menampilkan detail slot jadwal milik konselor.
     */
    public function show(Request $request, JadwalKonseling $jadwalKonseling): View
    {
        $this->profilMilikUser($request);
        $this->authorize('view', $jadwalKonseling);

        $jadwalKonseling->load([
            'konselor:konselor_id,nama,spesialisasi,status',
            'pelapor:user_id,nama_tampilan',
            'pelapor.profilPelapor:profil_id,user_id,alias',
        ]);

        return view('konselor.jadwal.show', [
            'title' => 'Detail Slot Jadwal - RuangAman',
            'jadwal' => $jadwalKonseling,
            'hasSesi' => $jadwalKonseling->hasSesiKonseling(),
        ]);
    }

    /**
     * Menampilkan form edit slot jadwal milik konselor.
     */
    public function edit(Request $request, JadwalKonseling $jadwalKonseling): View
    {
        $konselor = $this->profilMilikUser($request);
        $this->authorize('update', $jadwalKonseling);

        $jadwalKonseling->load([
            'pelapor:user_id,nama_tampilan',
            'pelapor.profilPelapor:profil_id,user_id,alias',
        ]);

        return view('konselor.jadwal.edit', [
            'title' => 'Ubah Slot Jadwal - RuangAman',
            'konselor' => $konselor,
            'jadwal' => $jadwalKonseling,
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
        ]);
    }

    /**
     * Memperbarui slot jadwal milik konselor.
     */
    public function update(UpdateJadwalKonselingRequest $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->profilMilikUser($request);
        $this->authorize('update', $jadwalKonseling);

        $data = $request->validated();
        $data['konselor_id'] = $jadwalKonseling->konselor_id;

        try {
            $updated = $this->jadwalService->perbaruiSlot($jadwalKonseling, $data);
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('konselor.jadwal.show', $updated)
            ->with('success', 'Slot jadwal konseling berhasil diperbarui.');
    }

    /**
     * Membatalkan slot jadwal milik konselor.
     */
    public function batalkan(Request $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->profilMilikUser($request);
        $this->authorize('cancelSlot', $jadwalKonseling);

        try {
            $this->jadwalService->batalkanSlotOlehPetugas($jadwalKonseling);

            return redirect()
                ->route('konselor.jadwal.show', $jadwalKonseling)
                ->with('success', 'Slot jadwal konseling berhasil dibatalkan.');
        } catch (DomainException $e) {
            return redirect()
                ->back(fallback: route('konselor.jadwal.show', $jadwalKonseling))
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menandai slot jadwal milik konselor yang telah dipesan menjadi Selesai.
     */
    public function selesai(Request $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->profilMilikUser($request);
        $this->authorize('completeSlot', $jadwalKonseling);

        try {
            $this->jadwalService->tandaiSelesai($jadwalKonseling);

            return redirect()
                ->route('konselor.jadwal.show', $jadwalKonseling)
                ->with('success', 'Slot jadwal konseling berhasil ditandai selesai.');
        } catch (DomainException $e) {
            return redirect()
                ->back(fallback: route('konselor.jadwal.show', $jadwalKonseling))
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menghapus permanen slot jadwal milik konselor yang belum dipesan.
     */
    public function destroy(Request $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->profilMilikUser($request);
        $this->authorize('delete', $jadwalKonseling);

        try {
            $this->jadwalService->hapusPermanen($jadwalKonseling);

            return redirect()
                ->route('konselor.jadwal.index')
                ->with('success', 'Slot jadwal konseling berhasil dihapus permanen.');
        } catch (DomainException $e) {
            return redirect()
                ->route('konselor.jadwal.index')
                ->with('error', $e->getMessage());
        }
    }

    private function profilMilikUser(Request $request): Konselor
    {
        /** @var Konselor|null $konselor */
        $konselor = $request->user()->konselor;

        abort_if(
            $konselor === null,
            404,
            'Profil konselor belum tersedia. Hubungi Admin Kasus untuk melengkapi data profil Anda.'
        );

        return $konselor;
    }
}
