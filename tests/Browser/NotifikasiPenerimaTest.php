<?php

namespace Tests\Browser;

use App\Models\KegiatanEdukasi;
use App\Models\PendaftaranKegiatan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) lanjutan PBI-18 Manajemen Notifikasi (PKBC-26), PIC Tester: Ghalib.
 *  - UAT-064: Admin mencari pengguna penerima di form notifikasi sistem (PR #53).
 *  - UAT-065: Admin mengirim notifikasi ke peserta satu kegiatan menurut kelompok kehadiran (PR #57).
 * Partisi input:
 *  - Pencarian berdasarkan nama, email, dan role; kata kunci tanpa hasil; akun nonaktif tidak muncul.
 *  - Kelompok peserta "hanya yang hadir" dan "semua peserta terdaftar"; pendaftaran dibatalkan tidak pernah menerima.
 */
class NotifikasiPenerimaTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected $seed = true;

    private function admin(): User
    {
        return User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
    }

    private function buatPelapor(string $email, string $nama, string $status = 'aktif'): User
    {
        return User::query()->create([
            'role_id' => Role::query()->where('nama_role', 'Pelapor')->value('role_id'),
            'nama_tampilan' => $nama,
            'email' => $email,
            'password_hash' => 'password',
            'status' => $status,
        ]);
    }

    /** Klik radio lewat JavaScript karena input radio disembunyikan oleh label bergaya kartu. */
    private function pilihRadio(Browser $browser, string $nama, string $nilai): void
    {
        $browser->script("document.querySelector('input[name={$nama}][value={$nilai}]').click();");
    }

    private function jumlahNotifikasi(User $user, string $judul): int
    {
        return DB::table('notifikasi')->where('user_id', $user->user_id)->where('judul', $judul)->count();
    }

    public function test_uat_064_admin_mencari_pengguna_penerima_notifikasi(): void
    {
        $tujuan = $this->buatPelapor('sekar.uat064@ruangaman.test', 'Sekar Wangi');
        $this->buatPelapor('nonaktif.uat064@ruangaman.test', 'Akun Nonaktif Uji', 'nonaktif');
        $judul = 'Info khusus untuk Sekar';

        $this->browse(function (Browser $browser) use ($tujuan, $judul) {
            $browser->loginAs($this->admin())
                ->visit('/admin/notifikasi-sistem/create')
                ->waitForText('Judul Notifikasi', 5)
                ->type('judul', $judul)
                ->type('pesan', 'Pesan uji UAT-064 untuk satu pengguna yang dicari.');
            $this->pilihRadio($browser, 'target', 'user');
            $browser->waitForText('Pengguna Penerima');

            // 1. Cari berdasarkan nama
            $browser->type('#cari_pengguna', 'sekar')
                ->waitFor('#daftar_pengguna li[role=option]')
                ->assertSeeIn('#daftar_pengguna', 'Sekar Wangi')
                ->assertSeeIn('#daftar_pengguna', 'sekar.uat064@ruangaman.test');

            // 2. Cari berdasarkan email dan role
            $browser->clear('#cari_pengguna')->type('#cari_pengguna', 'konselor.bagas')
                ->waitForTextIn('#daftar_pengguna', 'konselor.bagas@ruangaman.test')
                ->clear('#cari_pengguna')->type('#cari_pengguna', 'Konselor')
                ->waitForTextIn('#daftar_pengguna', 'Konselor')
                ->assertDontSeeIn('#daftar_pengguna', 'Sekar Wangi');

            // 3. Kata kunci tanpa hasil dan akun nonaktif tidak muncul
            $browser->clear('#cari_pengguna')->type('#cari_pengguna', 'tidak-ada-pengguna-xyz')
                ->waitForTextIn('#daftar_pengguna', 'Tidak ada pengguna aktif yang cocok.')
                ->clear('#cari_pengguna')->type('#cari_pengguna', 'Nonaktif Uji')
                ->waitForTextIn('#daftar_pengguna', 'Tidak ada pengguna aktif yang cocok.')
                ->screenshot('uat064_pencarian_tanpa_hasil');

            // 4. Pilih penerima, lalu simpan dan kirim sekarang
            $browser->clear('#cari_pengguna')->type('#cari_pengguna', 'sekar')
                ->waitFor('#daftar_pengguna li[role=option]')
                ->click('#daftar_pengguna li[role=option]')
                ->waitForText('Ganti')
                ->assertSee('Sekar Wangi')
                ->screenshot('uat064_penerima_terpilih');
            $this->pilihRadio($browser, 'waktu_kirim', 'sekarang');
            $browser->press('Simpan Notifikasi')
                ->waitForText($judul)
                ->screenshot('uat064_notifikasi_terkirim');

            $this->assertSame(
                $tujuan->user_id,
                (int) DB::table('notifikasi_sistem')->where('judul', $judul)->value('target_user_id')
            );
        });

        $this->assertSame(1, $this->jumlahNotifikasi($tujuan, $judul));
        $this->assertSame(1, DB::table('notifikasi')->where('judul', $judul)->count());
    }

    public function test_uat_065_admin_mengirim_notifikasi_ke_peserta_kegiatan(): void
    {
        $kegiatan = KegiatanEdukasi::query()->create([
            'judul' => 'Webinar Pemulihan UAT-065',
            'deskripsi' => 'Kegiatan uji untuk notifikasi peserta.',
            'narasumber' => 'Dr. Maya Larasati, M.Psi.',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '11:00:00',
            'metode' => KegiatanEdukasi::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/uat-065',
            'kuota' => 30,
            'status' => KegiatanEdukasi::STATUS_SELESAI,
        ]);

        $hadir = $this->buatPelapor('hadir.uat065@ruangaman.test', 'Peserta Hadir');
        $tidakHadir = $this->buatPelapor('absen.uat065@ruangaman.test', 'Peserta Tidak Hadir');
        $batal = $this->buatPelapor('batal.uat065@ruangaman.test', 'Peserta Batal');

        foreach ([
            [$hadir, PendaftaranKegiatan::STATUS_HADIR],
            [$tidakHadir, PendaftaranKegiatan::STATUS_TIDAK_HADIR],
            [$batal, PendaftaranKegiatan::STATUS_DIBATALKAN],
        ] as [$user, $status]) {
            PendaftaranKegiatan::query()->create([
                'kegiatan_id' => $kegiatan->kegiatan_id,
                'user_id' => $user->user_id,
                'status_pendaftaran' => $status,
            ]);
        }

        $judulSertifikat = 'Sertifikat webinar tersedia';
        $judulRekaman = 'Rekaman webinar untuk semua peserta';

        $this->browse(function (Browser $browser) use ($kegiatan, $judulSertifikat, $judulRekaman) {
            foreach ([[$judulSertifikat, 'hadir', 'uat065_kirim_ke_yang_hadir'], [$judulRekaman, 'terdaftar', 'uat065_kirim_ke_semua_peserta']] as [$judul, $kelompok, $shot]) {
                $browser->loginAs($this->admin())
                    ->visit('/admin/notifikasi-sistem/create')
                    ->waitForText('Judul Notifikasi', 5)
                    ->type('judul', $judul)
                    ->type('pesan', 'Pesan uji UAT-065 untuk peserta kegiatan.');
                $this->pilihRadio($browser, 'target', 'kegiatan');
                $browser->waitForText('Kelompok Peserta')
                    ->select('target_kegiatan_id', (string) $kegiatan->kegiatan_id)
                    ->select('target_status_peserta', $kelompok);
                $this->pilihRadio($browser, 'waktu_kirim', 'sekarang');
                $browser->screenshot($shot.'_form')
                    ->press('Simpan Notifikasi')
                    ->waitForText($judul)
                    ->screenshot($shot);
            }
        });

        // Kelompok "hanya yang hadir": hanya peserta hadir yang menerima
        $this->assertSame(1, $this->jumlahNotifikasi($hadir, $judulSertifikat));
        $this->assertSame(0, $this->jumlahNotifikasi($tidakHadir, $judulSertifikat));
        $this->assertSame(0, $this->jumlahNotifikasi($batal, $judulSertifikat));

        // Kelompok "semua peserta terdaftar": hadir dan tidak hadir menerima, yang batal tidak
        $this->assertSame(1, $this->jumlahNotifikasi($hadir, $judulRekaman));
        $this->assertSame(1, $this->jumlahNotifikasi($tidakHadir, $judulRekaman));
        $this->assertSame(0, $this->jumlahNotifikasi($batal, $judulRekaman));

        // Peserta yang hadir melihat notifikasinya di halaman Notifikasi Saya
        $this->browse(function (Browser $browser) use ($hadir, $judulSertifikat) {
            $browser->loginAs($hadir)
                ->visit('/notifikasi')
                ->assertSee($judulSertifikat)
                ->screenshot('uat065_peserta_hadir_menerima');
        });
    }
}
