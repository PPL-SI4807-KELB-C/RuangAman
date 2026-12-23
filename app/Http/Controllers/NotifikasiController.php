<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * PBI-18: Manajemen Notifikasi Sistem.
 * Pengguna melihat daftar, menandai dibaca/belum dibaca, dan menghapus notifikasi miliknya.
 * Notifikasi dikirim oleh sistem (NotifikasiService), bukan dibuat oleh penerima.
 *
 * Panel lonceng di navbar dan daftar notifikasi memakai endpoint yang sama
 * dengan permintaan JSON (Accept: application/json), sehingga pengguna dapat
 * membaca dan mengelola notifikasi tanpa berpindah halaman. Tanpa JavaScript,
 * aksi tetap berjalan sebagai form biasa yang mengalihkan kembali.
 */
class NotifikasiController extends Controller
{
    private const FILTER_STATUS = ['semua', 'belum-dibaca', 'dibaca'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Notifikasi::class);

        $user = Auth::user();
        $status = in_array($request->query('status'), self::FILTER_STATUS, true) ? $request->query('status') : 'semua';
        $tipe = array_key_exists((string) $request->query('tipe'), Notifikasi::LABEL_TIPE) ? $request->query('tipe') : null;

        $notifikasiList = Notifikasi::query()
            ->milik($user)
            ->when($status === 'belum-dibaca', fn ($q) => $q->belumDibaca())
            ->when($status === 'dibaca', fn ($q) => $q->sudahDibaca())
            ->when($tipe !== null, fn ($q) => $q->where('tipe', $tipe))
            ->orderByDesc('created_at')
            ->orderByDesc('notifikasi_id')
            ->paginate(config('notifikasi.per_halaman', 10))
            ->withQueryString();

        $jumlahBelumDibaca = Notifikasi::query()->milik($user)->belumDibaca()->count();
        $jumlahSudahDibaca = Notifikasi::query()->milik($user)->sudahDibaca()->count();

        return view('notifikasi.index', [
            'title' => 'Notifikasi Saya - RuangAman',
            'notifikasiList' => $notifikasiList,
            'jumlahBelumDibaca' => $jumlahBelumDibaca,
            'jumlahSudahDibaca' => $jumlahSudahDibaca,
            'status' => $status,
            'tipe' => $tipe,
            'daftarTipe' => Notifikasi::LABEL_TIPE,
        ]);
    }

    /**
     * Data panel lonceng di navbar: notifikasi terbaru milik pengguna (JSON).
     */
    public function panel(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Notifikasi::class);

        $notifikasiList = Notifikasi::query()
            ->milik(Auth::user())
            ->when($request->query('status') === 'belum-dibaca', fn ($q) => $q->belumDibaca())
            ->orderByDesc('created_at')
            ->orderByDesc('notifikasi_id')
            ->limit((int) config('notifikasi.jumlah_panel', 8))
            ->get();

        return response()->json([
            'jumlah_belum_dibaca' => $this->jumlahBelumDibaca(),
            'notifikasi' => $notifikasiList->map(fn (Notifikasi $n) => $this->keArray($n))->values(),
        ]);
    }

    /**
     * Menampilkan detail notifikasi dan otomatis menandainya sebagai dibaca.
     * Dipertahankan sebagai cadangan bila JavaScript tidak aktif.
     */
    public function show(Notifikasi $notifikasi): View
    {
        $this->authorize('view', $notifikasi);

        if (! $notifikasi->sudahDibaca()) {
            $notifikasi->update(['read_at' => now()]);
        }

        return view('notifikasi.show', [
            'title' => 'Detail Notifikasi - RuangAman',
            'notifikasi' => $notifikasi,
        ]);
    }

    public function tandaiDibaca(Request $request, Notifikasi $notifikasi): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $notifikasi);

        if (! $notifikasi->sudahDibaca()) {
            $notifikasi->update(['read_at' => now()]);
        }

        if ($request->expectsJson()) {
            return $this->jawabanJson('Notifikasi ditandai sudah dibaca.', $notifikasi);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiBelumDibaca(Request $request, Notifikasi $notifikasi): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $notifikasi);

        $notifikasi->update(['read_at' => null]);

        if ($request->expectsJson()) {
            return $this->jawabanJson('Notifikasi ditandai belum dibaca.', $notifikasi);
        }

        return redirect()
            ->route('notifikasi.index')
            ->with('success', 'Notifikasi ditandai belum dibaca.');
    }

    public function tandaiSemuaDibaca(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('viewAny', Notifikasi::class);

        $jumlah = Notifikasi::query()
            ->milik(Auth::user())
            ->belumDibaca()
            ->update(['read_at' => now()]);

        $pesan = $jumlah > 0
            ? "{$jumlah} notifikasi ditandai sudah dibaca."
            : 'Tidak ada notifikasi yang belum dibaca.';

        if ($request->expectsJson()) {
            return $this->jawabanJson($pesan);
        }

        return back()->with('success', $pesan);
    }

    public function destroy(Request $request, Notifikasi $notifikasi): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $notifikasi);

        $notifikasi->delete();

        if ($request->expectsJson()) {
            return $this->jawabanJson('Notifikasi berhasil dihapus.');
        }

        return redirect()
            ->route('notifikasi.index')
            ->with('success', 'Notifikasi berhasil dihapus.');
    }

    /**
     * Menghapus seluruh notifikasi milik pengguna yang sudah dibaca.
     */
    public function hapusSudahDibaca(): RedirectResponse
    {
        $this->authorize('viewAny', Notifikasi::class);

        $jumlah = Notifikasi::query()
            ->milik(Auth::user())
            ->sudahDibaca()
            ->delete();

        return redirect()
            ->route('notifikasi.index')
            ->with('success', $jumlah > 0
                ? "{$jumlah} notifikasi yang sudah dibaca berhasil dihapus."
                : 'Tidak ada notifikasi yang sudah dibaca untuk dihapus.');
    }

    private function jumlahBelumDibaca(): int
    {
        return Notifikasi::query()->milik(Auth::user())->belumDibaca()->count();
    }

    private function jawabanJson(string $pesan, ?Notifikasi $notifikasi = null): JsonResponse
    {
        return response()->json([
            'pesan' => $pesan,
            'jumlah_belum_dibaca' => $this->jumlahBelumDibaca(),
            'notifikasi' => $notifikasi ? $this->keArray($notifikasi->refresh()) : null,
        ]);
    }

    /**
     * Bentuk data satu notifikasi untuk panel lonceng.
     *
     * @return array<string, mixed>
     */
    private function keArray(Notifikasi $notifikasi): array
    {
        return [
            'id' => $notifikasi->notifikasi_id,
            'judul' => $notifikasi->judul,
            'pesan' => $notifikasi->pesan,
            'label_tipe' => $notifikasi->labelTipe(),
            'ikon' => $notifikasi->ikonTipe(),
            'dibaca' => $notifikasi->sudahDibaca(),
            'waktu_relatif' => $notifikasi->created_at?->diffForHumans(),
            'waktu_lengkap' => $notifikasi->created_at?->translatedFormat('d M Y, H:i').' WIB',
            'url_baca' => route('notifikasi.baca', $notifikasi),
            'url_belum_dibaca' => route('notifikasi.belum-dibaca', $notifikasi),
            'url_hapus' => route('notifikasi.destroy', $notifikasi),
        ];
    }
}
