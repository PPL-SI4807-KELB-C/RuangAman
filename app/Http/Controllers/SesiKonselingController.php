<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSesiKonselingRequest;
use App\Http\Requests\UpdateSesiKonselingRequest;
use App\Models\Konselor;
use App\Models\SesiKonseling;
use App\Services\SesiKonselingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SesiKonselingController extends Controller
{
    public function __construct(
        private readonly SesiKonselingService $sesiService
    ) {}

    /**
     * Menampilkan daftar riwayat & catatan sesi konseling.
     * Admin Kasus melihat semua sesi; Konselor hanya melihat sesi pada jadwal miliknya.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SesiKonseling::class);

        $user = $request->user();
        $search = trim((string) $request->input('search', ''));
        $konselorId = (string) $request->input('konselor_id', '');

        $profilKonselor = $user->isAdminKasus() ? null : $user->konselor;

        $sesiList = DB::table('sesi_konseling')
            ->join('jadwal_konseling', 'jadwal_konseling.jadwal_id', '=', 'sesi_konseling.jadwal_id')
            ->join('konselor', 'konselor.konselor_id', '=', 'jadwal_konseling.konselor_id')
            ->leftJoin('users', 'users.user_id', '=', 'jadwal_konseling.user_id')
            ->leftJoin('profil_pelapor', 'profil_pelapor.user_id', '=', 'jadwal_konseling.user_id')
            ->when(! $user->isAdminKasus(), function ($query) use ($profilKonselor): void {
                $query->where('jadwal_konseling.konselor_id', $profilKonselor?->konselor_id ?? -1);
            })
            ->when($user->isAdminKasus() && $konselorId !== '' && ctype_digit($konselorId), function ($query) use ($konselorId): void {
                $query->where('jadwal_konseling.konselor_id', (int) $konselorId);
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('sesi_konseling.catatan', 'like', "%{$search}%")
                        ->orWhere('sesi_konseling.hasil', 'like', "%{$search}%")
                        ->orWhere('konselor.nama', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('jadwal_konseling.tanggal')
            ->orderByDesc('sesi_konseling.created_at')
            ->select([
                'sesi_konseling.sesi_id',
                'sesi_konseling.jadwal_id',
                'sesi_konseling.catatan',
                'sesi_konseling.hasil',
                'sesi_konseling.created_at',
                'jadwal_konseling.tanggal',
                'jadwal_konseling.waktu_mulai',
                'jadwal_konseling.waktu_selesai',
                'jadwal_konseling.metode',
                'konselor.nama as nama_konselor',
                'konselor.spesialisasi as spesialisasi_konselor',
                'users.nama_tampilan as nama_tampilan_pelapor',
                'profil_pelapor.alias as alias_pelapor',
            ])
            ->paginate(10)
            ->withQueryString();

        $konselorOptions = $user->isAdminKasus()
            ? Konselor::query()->orderBy('nama')->pluck('nama', 'konselor_id')->all()
            : [];

        return view('sesi-konseling.index', [
            'title' => 'Manajemen Sesi Konseling - RuangAman',
            'sesiList' => $sesiList,
            'search' => $search,
            'selectedKonselorId' => $konselorId,
            'konselorOptions' => $konselorOptions,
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

        $jadwalOptions = $this->sesiService
            ->jadwalBelumBersesi($konselor)
            ->mapWithKeys(function ($row): array {
                $tgl = \Illuminate\Support\Carbon::parse($row->tanggal)->translatedFormat('d M Y');
                $jam = substr((string) $row->waktu_mulai, 0, 5).'–'.substr((string) $row->waktu_selesai, 0, 5).' WIB';
                $pemesan = $row->alias_pelapor ?: ($row->nama_tampilan_pelapor ?? 'Belum dipesan');

                return [
                    $row->jadwal_id => "{$tgl} ({$jam}) · {$row->nama_konselor} · {$pemesan} [".ucfirst((string) $row->metode).']',
                ];
            })
            ->all();

        return view('sesi-konseling.create', [
            'title' => 'Catat Sesi Konseling - RuangAman',
            'sesi' => new SesiKonseling(),
            'jadwalOptions' => $jadwalOptions,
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

        return view('sesi-konseling.edit', [
            'title' => 'Ubah Catatan Sesi Konseling - RuangAman',
            'sesi' => $sesiKonseling,
            'jadwalInfo' => $sesiKonseling->jadwalInfo(),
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
     * Menghapus permanen catatan sesi konseling.
     */
    public function destroy(SesiKonseling $sesiKonseling): RedirectResponse
    {
        $this->authorize('delete', $sesiKonseling);

        $this->sesiService->hapusPermanen($sesiKonseling);

        return redirect()
            ->route('sesi-konseling.index')
            ->with('success', 'Catatan sesi konseling berhasil dihapus.');
    }
}
