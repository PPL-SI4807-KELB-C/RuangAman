<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Menyusun isi sidebar navigasi (PKBC-66) sesuai role pengguna yang login.
 *
 * Bentuk keluaran: daftar seksi. Setiap seksi punya judul (boleh null) dan item.
 * Item berupa tautan langsung (punya `url`) atau grup yang punya `anak` (submenu).
 * Penanda `aktif` dihitung dari nama route supaya grup halaman yang sedang dibuka
 * terbuka otomatis dan tautannya tersorot.
 */
class MenuSidebar
{
    public function __construct(private readonly Request $request) {}

    /** @return array<int, array{judul: ?string, item: array<int, array<string, mixed>>}> */
    public function untuk(User $user, int $notifikasiBelumDibaca = 0): array
    {
        $seksi = [[
            'judul' => null,
            'item' => array_values(array_filter([
                $this->tautan('Dashboard', 'dashboard', route('dashboard'), ['dashboard']),
                Gate::forUser($user)->allows('kelola-notifikasi')
                    ? $this->tautan('Notifikasi', 'lonceng', route('notifikasi.index'), ['notifikasi.*'], $notifikasiBelumDibaca)
                    : null,
            ])),
        ]];

        if ($user->isPelapor()) {
            $seksi[] = ['judul' => 'Layanan Saya', 'item' => $this->menuPelapor()];
        }

        if ($user->isKonselor()) {
            $seksi[] = ['judul' => 'Ruang Konselor', 'item' => $this->menuKonselor()];
        }

        if (Gate::forUser($user)->allows('admin-kasus')) {
            $seksi[] = ['judul' => 'Ruang Admin', 'item' => $this->menuAdmin()];
        }

        $seksi[] = ['judul' => 'Informasi', 'item' => [$this->menuJelajahi($user)]];

        return $seksi;
    }

    /** @return array<int, array<string, mixed>> */
    private function menuPelapor(): array
    {
        return [
            $this->grup('Pelaporan', 'dokumen', [
                $this->tautan('Buat Laporan', null, route('laporan.create'), ['laporan.create']),
                $this->tautan('Laporan Saya', null, route('laporan.index'), ['laporan.index', 'laporan.show', 'laporan.edit']),
                $this->tautan('Lacak Laporan', null, route('lacak.form'), ['lacak.*']),
            ]),
            $this->grup('Konseling', 'obrolan', [
                $this->tautan('Pesan Konseling', null, route('konseling.index'), ['konseling.index', 'konseling.show']),
                $this->tautan('Jadwal Konseling Saya', null, route('konseling.jadwal-saya'), ['konseling.jadwal-saya']),
            ]),
            $this->grup('Edukasi', 'buku', [
                $this->tautan('Artikel', null, route('artikel.index'), ['artikel.*']),
                $this->tautan('Kegiatan', null, route('kegiatan.index'), ['kegiatan.*']),
                $this->tautan('Pendaftaran Saya', null, route('pendaftaran-kegiatan.index'), ['pendaftaran-kegiatan.*']),
                $this->tautan('Feedback Saya', null, route('feedback-saya.index'), ['feedback-saya.*']),
            ]),
            $this->tautan('Profil & Mode Anonim', 'pengguna', route('profil-pelapor.edit'), ['profil-pelapor.*']),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function menuKonselor(): array
    {
        return [
            $this->tautan('Log Penanganan', 'perisai', route('log-penanganan.index'), ['log-penanganan.*']),
            $this->grup('Konseling', 'obrolan', [
                $this->tautan('Jadwal Konseling', null, route('konselor.jadwal.index'), ['konselor.jadwal.*']),
                $this->tautan('Sesi Konseling', null, route('sesi-konseling.index'), ['sesi-konseling.*']),
            ]),
            $this->tautan('Profil Saya', 'pengguna', route('konselor.profil.edit'), ['konselor.profil.*']),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function menuAdmin(): array
    {
        $instansiAktif = ($this->request->routeIs('instansi.*') && ! $this->request->routeIs('instansi.publik'))
            || $this->request->routeIs('admin.instansi.*');

        return [
            $this->grup('Penanganan Kasus', 'perisai', [
                $this->tautan('Status Kasus', null, route('admin.status-kasus.index'), ['admin.status-kasus.*']),
                $this->tautan('Penugasan Kasus', null, route('admin.penanganan-kasus.index'), ['admin.penanganan-kasus.*']),
                $this->tautan('Log Penanganan', null, route('log-penanganan.index'), ['log-penanganan.*']),
                ['label' => 'Instansi Bantuan', 'ikon' => null, 'url' => route('instansi.index'), 'aktif' => $instansiAktif, 'lencana' => 0],
            ]),
            $this->grup('Konseling', 'obrolan', [
                $this->tautan('Data Konselor', null, route('admin.konselor.index'), ['admin.konselor.*']),
                $this->tautan('Jadwal Konseling', null, route('admin.jadwal-konseling.index'), ['admin.jadwal-konseling.*']),
                $this->tautan('Sesi Konseling', null, route('sesi-konseling.index'), ['sesi-konseling.*']),
            ]),
            $this->grup('Tata Kelola Konten', 'buku', [
                $this->tautan('Artikel Edukasi', null, route('admin.artikel.index'), ['admin.artikel.*']),
                $this->tautan('Kategori Artikel', null, route('admin.kategori-artikel.index'), ['admin.kategori-artikel.*']),
                $this->tautan('Feedback Artikel', null, route('admin.feedback-artikel.index'), ['admin.feedback-artikel.*']),
                $this->tautan('Kegiatan Edukasi', null, route('admin.kegiatan-edukasi.index'), ['admin.kegiatan-edukasi.*']),
                $this->tautan('Halaman Informasi', null, route('admin.halaman-informasi.index'), ['admin.halaman-informasi.*']),
                $this->tautan('Glosarium KBG', null, route('admin.glosarium.index'), ['admin.glosarium.*']),
                $this->tautan('Pengumuman', null, route('admin.pengumuman.index'), ['admin.pengumuman.*']),
                $this->tautan('FAQ / Pusat Bantuan', null, route('admin.faq.index'), ['admin.faq.*']),
            ]),
            $this->grup('Pengguna & Sistem', 'grup', [
                $this->tautan('Akun Pengguna', null, route('admin.users.index'), ['admin.users.*']),
                $this->tautan('Notifikasi Sistem', null, route('admin.notifikasi-sistem.index'), ['admin.notifikasi-sistem.*']),
            ]),
        ];
    }

    /** @return array<string, mixed> */
    private function menuJelajahi(User $user): array
    {
        $anak = [$this->tautan('Beranda', null, url('/'), ['home', 'welcome'])];

        if (! $user->isPelapor()) {
            $anak[] = $this->tautan('Artikel', null, route('artikel.index'), ['artikel.*']);
            $anak[] = $this->tautan('Kegiatan', null, route('kegiatan.index'), ['kegiatan.*']);
            $anak[] = $this->tautan('Lacak Laporan', null, route('lacak.form'), ['lacak.*']);
        }

        $anak[] = $this->tautan('Instansi Bantuan', null, route('instansi.publik'), ['instansi.publik']);
        $anak[] = $this->tautan('Glosarium', null, route('glosarium.index'), ['glosarium.*']);
        $anak[] = $this->tautan('Pengumuman', null, route('pengumuman.index'), ['pengumuman.*']);
        $anak[] = $this->tautan('Pusat Bantuan', null, route('faq.index'), ['faq.*']);

        return $this->grup('Jelajahi', 'bola-dunia', $anak);
    }

    /**
     * @param  array<int, string>  $polaRoute
     * @return array<string, mixed>
     */
    private function tautan(string $label, ?string $ikon, string $url, array $polaRoute, int $lencana = 0): array
    {
        return [
            'label' => $label,
            'ikon' => $ikon,
            'url' => $url,
            'aktif' => $this->request->routeIs(...$polaRoute),
            'lencana' => $lencana,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $anak
     * @return array<string, mixed>
     */
    private function grup(string $label, string $ikon, array $anak): array
    {
        return [
            'label' => $label,
            'ikon' => $ikon,
            'anak' => $anak,
            'aktif' => collect($anak)->contains('aktif', true),
        ];
    }
}
