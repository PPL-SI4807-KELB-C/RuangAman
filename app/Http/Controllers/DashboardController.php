<?php

namespace App\Http\Controllers;

use App\Models\Konselor;
use App\Models\LaporanKasus;
use App\Models\LogPenanganan;
use App\Models\PenangananKasus;
use App\Models\StatusKasus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * FR-02: setelah login pengguna diarahkan ke halaman sesuai perannya.
     */
    public function index(): View
    {
        $user = auth()->user();

        if ($user->isAdminKasus()) {
            return $this->admin();
        }

        if ($user->isKonselor()) {
            return $this->konselor($user);
        }

        if ($user->isPelapor()) {
            return $this->pelapor($user);
        }

        abort(403, 'Dashboard belum tersedia untuk peran Anda.');
    }

    /**
     * FR-04: jumlah laporan per status, grafik konseling per bulan, laporan terbaru.
     */
    private function admin(): View
    {
        $statusOrder = ['Pending', 'Proses', 'Selesai', 'Ditolak'];

        $statusList = StatusKasus::query()
            ->withCount('laporanKasus')
            ->get()
            ->sortBy(fn (StatusKasus $status) => array_search($status->nama_status, $statusOrder) ?? 99)
            ->values();

        $totalLaporan = $statusList->sum('laporan_kasus_count');
        $periode = $this->periodeKonseling();
        $konselingPerPeriode = $this->konselingSemuaPeriode();

        return view('dashboard.admin', [
            'title' => 'Dashboard Admin Kasus — RuangAman',
            'statusList' => $statusList,
            'totalLaporan' => $totalLaporan,
            'menungguVerifikasi' => $statusList->firstWhere('nama_status', 'Pending')?->laporan_kasus_count ?? 0,
            'periodeKonseling' => $periode,
            'daftarPeriodeKonseling' => self::PERIODE_KONSELING,
            'grafikStatus' => $this->grafikStatus($statusList->pluck('laporan_kasus_count', 'nama_status')),
            'grafikKonseling' => $this->grafikKonseling($konselingPerPeriode[$periode]),
            'dataKonselingPerPeriode' => $this->dataKonselingPerPeriode($konselingPerPeriode),
            'laporanTerbaru' => LaporanKasus::query()
                ->with(['statusKasus', 'penangananKasus.petugas'])
                ->latest('created_at')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * FR-05: kasus yang ditugaskan, jadwal konseling mendatang, aktivitas penanganan terbaru.
     */
    private function konselor(User $user): View
    {
        $profilKonselor = Konselor::query()->where('user_id', $user->user_id)->first();

        $kasusSaya = PenangananKasus::query()
            ->with(['laporanKasus.statusKasus'])
            ->where('petugas_id', $user->user_id)
            ->orderByDesc('tanggal_mulai')
            ->limit(5)
            ->get();

        $laporanSaya = $kasusSaya->pluck('laporan_id');

        $statusKasusSaya = PenangananKasus::query()
            ->with('laporanKasus.statusKasus')
            ->where('petugas_id', $user->user_id)
            ->get()
            ->countBy(fn (PenangananKasus $p) => $p->laporanKasus?->statusKasus?->nama_status ?? 'Tanpa status');

        return view('dashboard.konselor', [
            'title' => 'Dashboard Konselor — RuangAman',
            'namaKonselor' => $profilKonselor?->nama ?? $user->nama_tampilan,
            'kasusSaya' => $kasusSaya,
            'grafikStatus' => $this->grafikStatus($statusKasusSaya),
            'totalKasus' => PenangananKasus::query()->where('petugas_id', $user->user_id)->count(),
            'jadwalMendatang' => $profilKonselor === null
                ? collect()
                : DB::table('jadwal_konseling')
                    ->where('konselor_id', $profilKonselor->konselor_id)
                    ->where('tanggal', '>=', now()->toDateString())
                    ->where('status', '!=', 'dibatalkan')
                    ->orderBy('tanggal')
                    ->orderBy('waktu_mulai')
                    ->limit(5)
                    ->get(),
            'aktivitasTerbaru' => LogPenanganan::query()
                ->with(['laporanKasus', 'user.profilPelapor'])
                ->whereIn('laporan_id', $laporanSaya)
                ->orderByDesc('waktu')
                ->limit(5)
                ->get(),
            'totalAktivitas' => LogPenanganan::query()->whereIn('laporan_id', $laporanSaya)->count(),
            'totalJadwal' => $profilKonselor === null
                ? 0
                : DB::table('jadwal_konseling')
                    ->where('konselor_id', $profilKonselor->konselor_id)
                    ->where('tanggal', '>=', now()->toDateString())
                    ->where('status', '!=', 'dibatalkan')
                    ->count(),
        ]);
    }

    /**
     * FR-06: status laporan, jadwal konseling, dan pemberitahuan perubahan status.
     */
    private function pelapor(User $user): View
    {
        $statusSaya = StatusKasus::query()
            ->withCount(['laporanKasus' => fn ($query) => $query->where('user_id', $user->user_id)])
            ->get()
            ->pluck('laporan_kasus_count', 'nama_status');

        return view('dashboard.pelapor', [
            'grafikStatus' => $this->grafikStatus($statusSaya),
            'title' => 'Dashboard Pelapor — RuangAman',
            'alias' => $user->profilPelapor?->alias ?? $user->nama_tampilan,
            'laporanSaya' => LaporanKasus::query()
                ->with('statusKasus')
                ->where('user_id', $user->user_id)
                ->latest('created_at')
                ->limit(5)
                ->get(),
            'totalLaporan' => LaporanKasus::query()->where('user_id', $user->user_id)->count(),
            'totalProses' => LaporanKasus::query()
                ->where('user_id', $user->user_id)
                ->whereHas('statusKasus', fn ($query) => $query->where('nama_status', 'Proses'))
                ->count(),
            'jadwalMendatang' => DB::table('jadwal_konseling')
                ->where('user_id', $user->user_id)
                ->where('tanggal', '>=', now()->toDateString())
                ->where('status', '!=', 'dibatalkan')
                ->orderBy('tanggal')
                ->orderBy('waktu_mulai')
                ->limit(5)
                ->get(),
            'totalJadwal' => DB::table('jadwal_konseling')
                ->where('user_id', $user->user_id)
                ->where('tanggal', '>=', now()->toDateString())
                ->where('status', '!=', 'dibatalkan')
                ->count(),
            'belumDibaca' => DB::table('notifikasi')
                ->where('user_id', $user->user_id)
                ->whereNull('read_at')
                ->count(),
            'notifikasi' => DB::table('notifikasi')
                ->where('user_id', $user->user_id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
        ]);
    }

    /** Warna tetap per status supaya konsisten dengan lencana status. */
    private const WARNA_STATUS = [
        'Pending' => '#d97706',
        'Proses' => '#0284c7',
        'Selesai' => '#16a34a',
        'Ditolak' => '#dc2626',
    ];

    /**
     * Konfigurasi Chart.js donat untuk komposisi status laporan.
     *
     * @param  Collection<string, int>  $jumlahPerStatus  nama status => jumlah
     */
    private function grafikStatus(Collection $jumlahPerStatus): array
    {
        return [
            'type' => 'doughnut',
            'data' => [
                'labels' => $jumlahPerStatus->keys()->values()->all(),
                'datasets' => [[
                    'data' => $jumlahPerStatus->values()->map(fn ($n) => (int) $n)->all(),
                    'backgroundColor' => $jumlahPerStatus->keys()->map(fn ($nama) => self::WARNA_STATUS[$nama] ?? '#64748b')->all(),
                    'borderWidth' => 0,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'cutout' => '62%',
                'plugins' => ['legend' => ['position' => 'bottom']],
            ],
        ];
    }

    /**
     * Konfigurasi Chart.js batang untuk aktivitas konseling (deret periode awal).
     *
     * @param  array{labels: list<string>, data: list<int>}  $deret
     */
    private function grafikKonseling(array $deret): array
    {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => $deret['labels'],
                'datasets' => [[
                    'label' => 'Sesi konseling',
                    'data' => $deret['data'],
                    'backgroundColor' => '#0f766e',
                    'borderRadius' => 4,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            ],
        ];
    }

    /**
     * Pilihan periode grafik aktivitas konseling. ?periode=... hanya menentukan pilihan awal;
     * tombol filter mengganti grafik di browser tanpa memuat ulang halaman atau mengubah URL.
     * 'jumlah' = banyak keranjang terakhir yang ditampilkan, termasuk yang sedang berjalan.
     */
    public const PERIODE_KONSELING = [
        'harian' => ['nama' => 'Harian', 'judul' => 'per hari', 'ringkasan' => '14 hari terakhir', 'deskripsi' => 'empat belas hari terakhir', 'jumlah' => 14],
        'mingguan' => ['nama' => 'Mingguan', 'judul' => 'per minggu', 'ringkasan' => '12 minggu terakhir', 'deskripsi' => 'dua belas minggu terakhir', 'jumlah' => 12],
        'bulanan' => ['nama' => 'Bulanan', 'judul' => 'per bulan', 'ringkasan' => '6 bulan terakhir', 'deskripsi' => 'enam bulan terakhir', 'jumlah' => 6],
        'tahunan' => ['nama' => 'Tahunan', 'judul' => 'per tahun', 'ringkasan' => '5 tahun terakhir', 'deskripsi' => 'lima tahun terakhir', 'jumlah' => 5],
    ];

    public const PERIODE_KONSELING_BAWAAN = 'bulanan';

    /** Periode dari query string; nilai yang tidak dikenal jatuh ke bawaan (bulanan). */
    private function periodeKonseling(): string
    {
        $periode = request()->query('periode');

        return is_string($periode) && array_key_exists($periode, self::PERIODE_KONSELING)
            ? $periode
            : self::PERIODE_KONSELING_BAWAAN;
    }

    /** Awal keranjang (hari / minggu mulai Senin / bulan / tahun) yang memuat $tanggal. */
    private function awalKeranjang(CarbonInterface $tanggal, string $periode): CarbonInterface
    {
        return match ($periode) {
            'harian' => $tanggal->copy()->startOfDay(),
            'mingguan' => $tanggal->copy()->startOfWeek(CarbonInterface::MONDAY),
            'tahunan' => $tanggal->copy()->startOfYear(),
            default => $tanggal->copy()->startOfMonth(),
        };
    }

    /**
     * Deret N keranjang terakhir untuk setiap periode:
     * ['harian' => ['labels' => [...], 'data' => [...]], 'mingguan' => ..., ...].
     * Satu query mengambil tanggal sesi sejak awal keranjang tertua di semua periode, lalu
     * pengelompokan dilakukan di PHP (Carbon) agar portabel ke sqlite (pengujian) dan MySQL.
     * Tabel jadwal/sesi konseling belum punya modul CRUD, jadi dibaca lewat query builder.
     *
     * @return array<string, array{labels: list<string>, data: list<int>}>
     */
    private function konselingSemuaPeriode(): array
    {
        $keranjangPerPeriode = collect(self::PERIODE_KONSELING)->map(function (array $opsi, string $periode) {
            $sekarang = $this->awalKeranjang(now(), $periode);

            return collect(range($opsi['jumlah'] - 1, 0))->map(fn (int $mundur) => match ($periode) {
                'harian' => $sekarang->copy()->subDays($mundur),
                'mingguan' => $sekarang->copy()->subWeeks($mundur),
                'tahunan' => $sekarang->copy()->subYearsNoOverflow($mundur),
                default => $sekarang->copy()->subMonthsNoOverflow($mundur),
            });
        });

        $palingAwal = $keranjangPerPeriode->map(fn (Collection $keranjang) => $keranjang->first())->min();

        $tanggalSesi = DB::table('sesi_konseling')
            ->join('jadwal_konseling', 'jadwal_konseling.jadwal_id', '=', 'sesi_konseling.jadwal_id')
            ->where('jadwal_konseling.tanggal', '>=', $palingAwal->toDateString())
            ->pluck('jadwal_konseling.tanggal')
            ->filter()
            ->map(fn ($tanggal) => Carbon::parse($tanggal));

        return $keranjangPerPeriode->map(function (Collection $keranjang, string $periode) use ($tanggalSesi) {
            $perKeranjang = $tanggalSesi->countBy(
                fn (CarbonInterface $tanggal) => $this->awalKeranjang($tanggal, $periode)->toDateString()
            );

            return [
                'labels' => $keranjang->map(fn (CarbonInterface $awal) => match ($periode) {
                    'harian', 'mingguan' => $awal->translatedFormat('d M'),
                    'tahunan' => $awal->format('Y'),
                    default => $awal->translatedFormat('M Y'),
                })->values()->all(),
                'data' => $keranjang
                    ->map(fn (CarbonInterface $awal) => (int) ($perKeranjang[$awal->toDateString()] ?? 0))
                    ->values()
                    ->all(),
            ];
        })->all();
    }

    /**
     * Data untuk komponen Alpine 'grafikPeriode': grafik, judul, ringkasan, dan aria-label
     * tiap periode, supaya tombol filter mengganti grafik tanpa reload dan tanpa mengubah URL.
     *
     * @param  array<string, array{labels: list<string>, data: list<int>}>  $konselingPerPeriode
     * @return array<string, array{labels: list<string>, data: list<int>, judul: string, ringkasan: string, ariaLabel: string}>
     */
    private function dataKonselingPerPeriode(array $konselingPerPeriode): array
    {
        return collect(self::PERIODE_KONSELING)->map(fn (array $opsi, string $kunci) => [
            'labels' => $konselingPerPeriode[$kunci]['labels'],
            'data' => $konselingPerPeriode[$kunci]['data'],
            'judul' => 'Aktivitas konseling '.$opsi['judul'],
            'ringkasan' => array_sum($konselingPerPeriode[$kunci]['data']).' sesi '.$opsi['ringkasan'],
            'ariaLabel' => 'Grafik batang aktivitas konseling '.$opsi['judul'].', '.$opsi['deskripsi'],
        ])->all();
    }
}
