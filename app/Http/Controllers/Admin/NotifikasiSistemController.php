<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NotifikasiSistemRequest;
use App\Http\Requests\StoreNotifikasiSistemRequest;
use App\Http\Requests\UpdateNotifikasiSistemRequest;
use App\Models\KegiatanEdukasi;
use App\Models\NotifikasiSistem;
use App\Models\Role;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-18: CRUD notifikasi sistem oleh Admin Kasus.
 * Target: 1 user, 1 role, atau semua user; dikirim langsung atau terjadwal.
 */
class NotifikasiSistemController extends Controller
{
    public function __construct(private readonly NotifikasiService $notifikasiService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', NotifikasiSistem::class);

        // Pastikan kiriman terjadwal yang sudah jatuh tempo ikut terkirim.
        $this->notifikasiService->kirimYangJatuhTempo();

        $search = trim((string) $request->input('search', ''));
        $status = trim((string) $request->input('status', ''));

        $notifikasiList = NotifikasiSistem::query()
            ->with(['pembuat:user_id,nama_tampilan', 'targetUser:user_id,nama_tampilan', 'targetRole:role_id,nama_role', 'targetKegiatan:kegiatan_id,judul'])
            ->withCount(['notifikasi as jumlah_dibaca' => fn ($q) => $q->whereNotNull('read_at')])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('judul', 'like', "%{$search}%")
                        ->orWhere('pesan', 'like', "%{$search}%");
                });
            })
            ->when(array_key_exists($status, NotifikasiSistem::STATUS_OPTIONS), fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('notifikasi_sistem_id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.notifikasi-sistem.index', [
            'title' => 'Notifikasi Sistem - RuangAman',
            'notifikasiList' => $notifikasiList,
            'search' => $search,
            'selectedStatus' => $status,
            'statusOptions' => NotifikasiSistem::STATUS_OPTIONS,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', NotifikasiSistem::class);

        return view('admin.notifikasi-sistem.create', $this->dataForm(new NotifikasiSistem([
            'target' => NotifikasiSistem::TARGET_SEMUA,
        ]), 'Buat Notifikasi Sistem - RuangAman'));
    }

    public function store(StoreNotifikasiSistemRequest $request): RedirectResponse
    {
        $this->authorize('create', NotifikasiSistem::class);

        $notifikasiSistem = NotifikasiSistem::create($request->dataNotifikasi() + [
            'dibuat_oleh' => $request->user()->user_id,
        ]);

        return $this->setelahSimpan($request, $notifikasiSistem, 'dibuat');
    }

    public function show(NotifikasiSistem $notifikasiSistem): View
    {
        $this->authorize('view', $notifikasiSistem);

        $notifikasiSistem->load(['pembuat:user_id,nama_tampilan', 'targetUser:user_id,nama_tampilan', 'targetRole:role_id,nama_role', 'targetKegiatan:kegiatan_id,judul']);

        return view('admin.notifikasi-sistem.show', [
            'title' => 'Detail Notifikasi Sistem - RuangAman',
            'notifikasiSistem' => $notifikasiSistem,
            'jumlahDibaca' => $notifikasiSistem->notifikasi()->whereNotNull('read_at')->count(),
            'jumlahAktif' => $notifikasiSistem->notifikasi()->count(),
            'perkiraanPenerima' => $notifikasiSistem->sudahTerkirim()
                ? null
                : $this->notifikasiService->queryPenerima($notifikasiSistem)->count(),
        ]);
    }

    public function edit(NotifikasiSistem $notifikasiSistem): View
    {
        $this->authorize('update', $notifikasiSistem);

        return view('admin.notifikasi-sistem.edit', $this->dataForm($notifikasiSistem, 'Ubah Notifikasi Sistem - RuangAman'));
    }

    public function update(UpdateNotifikasiSistemRequest $request, NotifikasiSistem $notifikasiSistem): RedirectResponse
    {
        $this->authorize('update', $notifikasiSistem);

        $notifikasiSistem->update($request->dataNotifikasi());

        return $this->setelahSimpan($request, $notifikasiSistem, 'diperbarui');
    }

    /**
     * Mengirim kiriman terjadwal sekarang juga.
     */
    public function kirim(NotifikasiSistem $notifikasiSistem): RedirectResponse
    {
        $this->authorize('kirim', $notifikasiSistem);

        $jumlah = $this->notifikasiService->kirimNotifikasiSistem($notifikasiSistem);

        return redirect()
            ->route('admin.notifikasi-sistem.show', $notifikasiSistem)
            ->with('success', "Notifikasi terkirim ke {$jumlah} penerima.");
    }

    /**
     * Menghapus kiriman terjadwal, atau menarik kiriman terkirim dari semua penerima.
     * Salinan di tabel notifikasi ikut terhapus lewat cascade.
     */
    public function destroy(NotifikasiSistem $notifikasiSistem): RedirectResponse
    {
        $this->authorize('delete', $notifikasiSistem);

        $sudahTerkirim = $notifikasiSistem->sudahTerkirim();
        $jumlahDitarik = $notifikasiSistem->notifikasi()->count();
        $judul = $notifikasiSistem->judul;

        // Hapus salinan secara eksplisit agar tidak bergantung pada dukungan
        // foreign key di setiap driver database.
        $notifikasiSistem->notifikasi()->delete();
        $notifikasiSistem->delete();

        return redirect()
            ->route('admin.notifikasi-sistem.index')
            ->with('success', $sudahTerkirim
                ? "Notifikasi \"{$judul}\" ditarik dari {$jumlahDitarik} penerima."
                : "Notifikasi terjadwal \"{$judul}\" berhasil dihapus.");
    }

    private function setelahSimpan(NotifikasiSistemRequest $request, NotifikasiSistem $notifikasiSistem, string $aksi): RedirectResponse
    {
        if ($request->kirimSekarang()) {
            $jumlah = $this->notifikasiService->kirimNotifikasiSistem($notifikasiSistem);

            return redirect()
                ->route('admin.notifikasi-sistem.show', $notifikasiSistem)
                ->with('success', "Notifikasi {$aksi} dan terkirim ke {$jumlah} penerima.");
        }

        return redirect()
            ->route('admin.notifikasi-sistem.show', $notifikasiSistem)
            ->with('success', "Notifikasi {$aksi} dan dijadwalkan pada {$notifikasiSistem->jadwal_kirim->translatedFormat('d M Y, H:i')} WIB.");
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(NotifikasiSistem $notifikasiSistem, string $title): array
    {
        return [
            'title' => $title,
            'notifikasiSistem' => $notifikasiSistem,
            'targetOptions' => NotifikasiSistem::TARGET_OPTIONS,
            'waktuKirimOptions' => NotifikasiSistemRequest::WAKTU_KIRIM_OPTIONS,
            'pesertaOptions' => NotifikasiSistem::PESERTA_OPTIONS,
            'kegiatanOptions' => $this->opsiKegiatan(),
            'roleOptions' => Role::query()->orderBy('nama_role')->pluck('nama_role', 'role_id')->all(),
            // Daftar pengguna aktif untuk kotak pencarian penerima di form.
            'userOptions' => User::query()
                ->with('role:role_id,nama_role')
                ->where('status', 'aktif')
                ->orderBy('nama_tampilan')
                ->get(['user_id', 'nama_tampilan', 'email', 'role_id'])
                ->map(fn (User $user) => [
                    'id' => (int) $user->user_id,
                    'nama' => (string) $user->nama_tampilan,
                    'email' => (string) $user->email,
                    'role' => $user->role?->nama_role ?? 'Tanpa role',
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Kegiatan edukasi (selain draft) beserta jumlah peserta terdaftar, terbaru dulu.
     *
     * @return array<int, string>
     */
    private function opsiKegiatan(): array
    {
        return KegiatanEdukasi::query()
            ->where('status', '!=', KegiatanEdukasi::STATUS_DRAFT)
            ->withCount(['pendaftaranKegiatan as jumlah_peserta' => fn ($q) => $q->whereIn(
                'status_pendaftaran',
                NotifikasiSistem::STATUS_PENDAFTARAN_PESERTA[NotifikasiSistem::PESERTA_TERDAFTAR]
            )])
            ->orderByDesc('tanggal_mulai')
            ->get(['kegiatan_id', 'judul', 'tanggal_mulai', 'status'])
            ->mapWithKeys(fn (KegiatanEdukasi $kegiatan) => [
                $kegiatan->kegiatan_id => sprintf(
                    '%s — %s (%s, %d peserta)',
                    $kegiatan->judul,
                    $kegiatan->tanggal_mulai?->translatedFormat('d M Y') ?? '-',
                    $kegiatan->statusLabel(),
                    $kegiatan->jumlah_peserta,
                ),
            ])
            ->all();
    }
}
