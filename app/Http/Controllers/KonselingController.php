<?php

namespace App\Http\Controllers;

use App\Models\JadwalKonseling;
use App\Models\Konselor;
use App\Services\JadwalKonselingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KonselingController extends Controller
{
    public function __construct(
        private readonly JadwalKonselingService $jadwalService
    ) {}

    /**
     * Katalog pemesanan jadwal konseling untuk Pelapor (online & offline).
     */
    public function index(Request $request): View
    {
        $this->authorize('browseAvailable', JadwalKonseling::class);

        $konselorId = (string) $request->input('konselor_id', '');
        $metode = trim((string) $request->input('metode', ''));
        $tanggal = trim((string) $request->input('tanggal', ''));

        $today = now()->toDateString();
        $nowTime = now()->format('H:i:s');

        $konselorAktif = Konselor::query()
            ->aktif()
            ->select('konselor.*')
            ->selectSub(
                DB::table('jadwal_konseling')
                    ->selectRaw('count(*)')
                    ->whereColumn('jadwal_konseling.konselor_id', 'konselor.konselor_id')
                    ->where('jadwal_konseling.status', JadwalKonseling::STATUS_TERSEDIA)
                    ->whereNull('jadwal_konseling.user_id')
                    ->where(function ($sub) use ($today, $nowTime): void {
                        $sub->whereDate('jadwal_konseling.tanggal', '>', $today)
                            ->orWhere(function ($sameDay) use ($today, $nowTime): void {
                                $sameDay->whereDate('jadwal_konseling.tanggal', $today)
                                    ->where('jadwal_konseling.waktu_mulai', '>', $nowTime);
                            });
                    }),
                'slot_tersedia_count'
            )
            ->orderBy('nama')
            ->get();

        $slotTersedia = JadwalKonseling::query()
            ->with('konselor:konselor_id,nama,spesialisasi,bio,status')
            ->aktifUntukKatalog()
            ->when($konselorId !== '' && ctype_digit($konselorId), function ($query) use ($konselorId): void {
                $query->where('konselor_id', (int) $konselorId);
            })
            ->when($metode !== '' && array_key_exists($metode, JadwalKonseling::METODE_OPTIONS), function ($query) use ($metode): void {
                $query->where('metode', $metode);
            })
            ->when($tanggal !== '', function ($query) use ($tanggal): void {
                $query->whereDate('tanggal', $tanggal);
            })
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->paginate(12)
            ->withQueryString();

        $jumlahJadwalSaya = JadwalKonseling::query()
            ->where('user_id', $request->user()->user_id)
            ->where('status', JadwalKonseling::STATUS_DIPESAN)
            ->count();

        return view('konseling.index', [
            'title' => 'Pesan Jadwal Konseling - RuangAman',
            'konselorAktif' => $konselorAktif,
            'slotTersedia' => $slotTersedia,
            'selectedKonselorId' => $konselorId,
            'selectedMetode' => $metode,
            'selectedTanggal' => $tanggal,
            'metodeOptions' => JadwalKonseling::METODE_OPTIONS,
            'jumlahJadwalSaya' => $jumlahJadwalSaya,
        ]);
    }

    /**
     * Memesan slot jadwal konseling oleh Pelapor.
     */
    public function pesan(Request $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->authorize('book', $jadwalKonseling);

        try {
            $updated = $this->jadwalService->pesanSlot($jadwalKonseling, $request->user());

            return redirect()
                ->route('konseling.jadwal-saya')
                ->with(
                    'success',
                    "Jadwal konseling dengan {$updated->konselor->nama} pada {$updated->tanggal->translatedFormat('d M Y')} ({$updated->rentangWaktuLabel()}) berhasil dipesan."
                );
        } catch (DomainException $e) {
            return redirect()
                ->route('konseling.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menampilkan daftar "Jadwal Konseling Saya" milik Pelapor yang sedang login.
     */
    public function jadwalSaya(Request $request): View
    {
        $this->authorize('viewOwnBookings', JadwalKonseling::class);

        $status = trim((string) $request->input('status', ''));

        $jadwalList = JadwalKonseling::query()
            ->with('konselor:konselor_id,nama,spesialisasi,status')
            ->where('user_id', $request->user()->user_id)
            ->when($status !== '' && array_key_exists($status, JadwalKonseling::STATUS_OPTIONS), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('konseling.jadwal-saya', [
            'title' => 'Jadwal Konseling Saya - RuangAman',
            'jadwalList' => $jadwalList,
            'selectedStatus' => $status,
            'statusOptions' => JadwalKonseling::STATUS_OPTIONS,
        ]);
    }

    /**
     * Membatalkan pemesanan jadwal konseling milik Pelapor yang sedang login.
     */
    public function batalkan(Request $request, JadwalKonseling $jadwalKonseling): RedirectResponse
    {
        $this->authorize('cancelBooking', $jadwalKonseling);

        try {
            $updated = $this->jadwalService->batalkanPemesananOlehPelapor($jadwalKonseling, $request->user());

            return redirect()
                ->back(fallback: route('konseling.jadwal-saya'))
                ->with(
                    'success',
                    "Pemesanan konseling dengan {$updated->konselor->nama} pada {$updated->tanggal->translatedFormat('d M Y')} berhasil dibatalkan. Slot kini tersedia kembali."
                );
        } catch (DomainException $e) {
            return redirect()
                ->back(fallback: route('konseling.jadwal-saya'))
                ->with('error', $e->getMessage());
        }
    }
}
