<?php

namespace Tests\Browser;

use App\Models\LampiranLaporan;
use App\Models\LaporanKasus;
use App\Models\NotifikasiSistem;
use App\Models\Role;
use App\Models\StatusKasus;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Cross testing PIC Ghalib terhadap PBI-16, PBI-17, dan PBI-18 milik Fauzi.
 * Partisi pengujian mengikuti tab UAT Test Cases: UAT-014 s.d. 017, 020, 021, 056 s.d. 059.
 * Data uji memakai DatabaseSeeder pada SQLite khusus Dusk.
 */
class PelaporanNotifikasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    protected $seed = true;

    private function pelapor(string $email = 'pelapor@ruangaman.test'): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    /** Seeder tidak mengirim notifikasi saat environment testing, jadi data dibuat di sini. */
    private function kirimKePelapor(string $judul): NotifikasiSistem
    {
        $kiriman = NotifikasiSistem::query()->create([
            'judul' => $judul,
            'pesan' => 'Pesan uji untuk '.$judul,
            'target' => NotifikasiSistem::TARGET_ROLE,
            'target_role_id' => $this->pelapor()->role_id,
            'target_user_id' => null,
            'jadwal_kirim' => null,
            'dibuat_oleh' => User::query()->where('email', 'admin@ruangaman.test')->value('user_id'),
            'status' => NotifikasiSistem::STATUS_TERJADWAL,
        ]);
        app(NotifikasiService::class)->kirimNotifikasiSistem($kiriman);

        return $kiriman;
    }

    private function pelaporLain(): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'embun.pelapor@ruangaman.test'],
            [
                'role_id' => Role::query()->where('nama_role', 'Pelapor')->value('role_id') ?? $this->pelapor()->role_id,
                'nama_tampilan' => 'Embun Pagi',
                'password_hash' => 'password',
                'status' => 'aktif',
            ]
        );
        DB::table('profil_pelapor')->updateOrInsert(
            ['user_id' => $user->user_id],
            ['alias' => 'Embun Pagi', 'preferensi_anonim' => true, 'created_at' => now(), 'updated_at' => now()]
        );

        return $user;
    }

    /** Buat laporan Pending milik pelapor, dengan satu lampiran privat. */
    private function laporanBerlampiran(User $pemilik, string $judul = 'Laporan uji UAT'): LaporanKasus
    {
        $statusId = StatusKasus::query()->orderBy('status_id')->value('status_id');
        $laporan = LaporanKasus::query()->create([
            'user_id' => $pemilik->user_id,
            'status_id' => $statusId,
            'kode_laporan' => 'RA-2026-'.strtoupper(substr(md5($judul), 0, 6)),
            'judul' => $judul,
            'kategori_kekerasan' => 'Siber',
            'lokasi_kejadian' => 'Media sosial',
            'kronologi' => 'Kronologi uji untuk pengujian cross testing.',
            'waktu_kejadian' => '2026-12-10 10:00:00',
            'tingkat_urgensi' => 'rendah',
            'mode_anonim' => true,
        ]);
        $path = "private/laporan/{$laporan->laporan_id}/bukti.jpg";
        Storage::disk('local')->put($path, 'isi-bukti');
        LampiranLaporan::query()->create([
            'laporan_id' => $laporan->laporan_id,
            'nama_file' => 'bukti.jpg',
            'path_privat' => $path,
            'tipe_file' => 'image/jpeg',
            'ukuran_file' => 9,
            'created_at' => now(),
        ]);

        return $laporan;
    }

    /** Klik radio atau checkbox yang disembunyikan oleh styling lewat JavaScript. */
    private function klik(Browser $browser, string $selector): void
    {
        $browser->script("document.querySelector('{$selector}').click();");
    }

    /** Tekan tombol konfirmasi pada modal global (teks diawali "Ya,"). */
    private function konfirmasiModal(Browser $browser): void
    {
        $browser->pause(500);
        $browser->script("[...document.querySelectorAll('button')].find(b => b.offsetParent !== null && b.innerText.trim().startsWith('Ya,')).click();");
        $browser->pause(800);
    }

    public function test_uat_014_pelapor_kirim_laporan_dengan_lampiran(): void
    {
        $berkas = base_path('tests/Browser/fixtures/bukti.jpg');
        @mkdir(dirname($berkas), 0777, true);
        file_put_contents($berkas, base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='));

        $this->browse(function (Browser $browser) use ($berkas) {
            $browser->loginAs($this->pelapor())
                ->visit('/laporan/create')
                ->type('judul', 'Laporan uji UAT-014');
            $this->klik($browser, 'input[name=kategori_kekerasan][value=Siber]');
            $browser->script("document.querySelector('#waktu_kejadian').value = '2026-12-10T10:00';");
            $browser->select('tingkat_urgensi', 'rendah')
                ->type('lokasi_kejadian', 'Media sosial')
                ->type('kronologi', 'Kronologi uji UAT-014 untuk pengujian lampiran bukti.')
                ->attach('lampiran[]', $berkas);
            $this->klik($browser, '#persetujuan');
            $browser->press('Kirim laporan')
                ->waitForLocation('/laporan/sukses')
                ->assertSee('RA-')
                ->screenshot('uat014_laporan_terkirim');
        });

        $laporan = LaporanKasus::query()->where('judul', 'Laporan uji UAT-014')->firstOrFail();
        $this->assertMatchesRegularExpression('/^RA-\d{4}-[A-Z0-9]{6}$/', $laporan->kode_laporan);
        $lampiran = LampiranLaporan::query()->where('laporan_id', $laporan->laporan_id)->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($lampiran->path_privat));
        $this->assertStringStartsWith('private/', $lampiran->path_privat);
    }

    public function test_uat_015_unduh_lampiran_hanya_pemilik(): void
    {
        $pemilik = $this->pelapor();
        $laporan = $this->laporanBerlampiran($pemilik);
        $lampiran = $laporan->lampirans()->firstOrFail();
        $lain = $this->pelaporLain();

        $this->browse(function (Browser $browser, Browser $lainBrowser) use ($pemilik, $laporan, $lampiran, $lain) {
            $browser->loginAs($pemilik)
                ->visit('/laporan/'.$laporan->laporan_id)
                ->assertSee('Unduh Bukti')
                ->assertSeeLink('Unduh Bukti')
                ->screenshot('uat015_pemilik_detail');

            $lainBrowser->loginAs($lain)
                ->visit('/laporan/lampiran/'.$lampiran->lampiran_id.'/download')
                ->assertDontSee('isi-bukti')
                ->assertSee('403')
                ->screenshot('uat015_pelapor_lain_ditolak');
        });
    }

    public function test_uat_016_ubah_laporan_saat_pending(): void
    {
        $laporan = $this->laporanBerlampiran($this->pelapor());

        $this->browse(function (Browser $browser) use ($laporan) {
            $browser->loginAs($this->pelapor())
                ->visit('/laporan/'.$laporan->laporan_id.'/edit')
                ->type('kronologi', 'Kronologi uji dengan keterangan tambahan UAT-016.')
                ->press('Simpan Perubahan')
                ->waitForLocation('/laporan/'.$laporan->laporan_id)
                ->assertSee('keterangan tambahan UAT-016')
                ->screenshot('uat016_laporan_diubah');
        });
    }

    public function test_uat_017_tarik_laporan_sebelum_ditinjau(): void
    {
        $laporan = $this->laporanBerlampiran($this->pelapor(), 'Laporan uji UAT-017');

        $this->browse(function (Browser $browser) use ($laporan) {
            $browser->loginAs($this->pelapor())
                ->visit('/laporan')
                ->assertSee($laporan->kode_laporan)
                ->press('Tarik laporan')
                ->acceptDialog()
                ->waitUntilMissingText($laporan->kode_laporan)
                ->screenshot('uat017_laporan_ditarik');
        });

        // Ekspektasi UAT: terhapus lunak (baris tetap ada dengan deleted_at terisi).
        $this->assertTrue(Schema::hasColumn('laporan_kasus', 'deleted_at'), 'Tabel laporan_kasus tidak punya kolom deleted_at (hapus lunak).');
        $baris = DB::table('laporan_kasus')->where('laporan_id', $laporan->laporan_id)->first();
        $this->assertNotNull($baris, 'Baris laporan harus tetap ada setelah ditarik.');
        $this->assertNotNull($baris->deleted_at, 'Laporan yang ditarik harus punya deleted_at terisi.');
    }

    public function test_uat_020_ubah_alias_pelapor(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pelapor())
                ->visit('/profil-pelapor')
                ->type('alias', 'Senja Biru');
            $this->klik($browser, '#preferensi_anonim');
            $browser->press('Simpan Pengaturan')
                ->waitForText('berhasil')
                ->visit('/laporan/create')
                ->assertSee('Senja Biru')
                ->screenshot('uat020_alias_senja_biru');
        });

        $this->assertSame('Senja Biru', DB::table('profil_pelapor')->where('user_id', $this->pelapor()->user_id)->value('alias'));
    }

    public function test_uat_021_hapus_akun_pelapor(): void
    {
        $pelapor = $this->pelapor();
        $laporan = $this->laporanBerlampiran($pelapor, 'Laporan uji UAT-021');

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->pelapor())
                ->visit('/profil-pelapor')
                ->assertSee('Reset alias')
                ->assertSee('Hapus akun')
                ->press('Hapus akun')
                ->waitFor('#password_hapus')
                ->type('#password_hapus', 'password')
                ->screenshot('uat021_konfirmasi_hapus_akun')
                ->press('Ya, hapus akun')
                ->waitForLocation('/')
                ->screenshot('uat021_akun_terhapus');
        });

        // Akun terhapus, tetapi laporan lama tetap tersimpan sebagai laporan anonim.
        $this->assertDatabaseMissing('users', ['user_id' => $pelapor->user_id]);
        $baris = DB::table('laporan_kasus')->where('laporan_id', $laporan->laporan_id)->first();
        $this->assertNotNull($baris, 'Laporan lama harus tetap tersimpan.');
        $this->assertNull($baris->user_id, 'Laporan lama harus menjadi anonim (user_id NULL).');

        // Rollback migrasi di akhir tes gagal bila masih ada laporan tanpa pemilik (lihat down() migrasi PBI-17),
        // jadi laporan uji dibersihkan di sini.
        DB::table('lampiran_laporan')->where('laporan_id', $laporan->laporan_id)->delete();
        DB::table('laporan_kasus')->where('laporan_id', $laporan->laporan_id)->delete();
    }

    public function test_uat_056_admin_membuat_dan_mengirim_notifikasi(): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/notifikasi-sistem/create')
                ->type('judul', 'Jadwal webinar baru')
                ->type('pesan', 'Webinar edukasi baru telah dijadwalkan. Cek menu Edukasi.');
            $this->klik($browser, 'input[name=target][value=role]');
            $browser->script("const s = document.querySelector('#target_role_id'); s.value = [...s.options].find(o => o.text.includes('Pelapor')).value; s.dispatchEvent(new Event('change'));");
            $this->klik($browser, 'input[name=waktu_kirim][value=sekarang]');
            $browser->press('Simpan Notifikasi')
                ->waitForText('Jadwal webinar baru')
                ->screenshot('uat056_notifikasi_terkirim');
        });

        $this->assertSame('terkirim', DB::table('notifikasi_sistem')->where('judul', 'Jadwal webinar baru')->value('status'));
    }

    public function test_uat_057_notifikasi_hanya_ke_peran_tujuan(): void
    {
        $judul = $this->kirimKePelapor('Jadwal webinar baru')->judul;
        $konselor = User::query()->where('email', 'konselor@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser, Browser $kedua) use ($judul, $konselor) {
            $browser->loginAs($this->pelapor())->visit('/notifikasi')->assertSee($judul)->screenshot('uat057_pelapor_menerima');
            $kedua->loginAs($konselor)->visit('/notifikasi')->assertDontSee($judul)->screenshot('uat057_konselor_tidak_menerima');
        });
    }

    public function test_uat_058_admin_ubah_dan_tarik_notifikasi(): void
    {
        $admin = User::query()->where('email', 'admin@ruangaman.test')->firstOrFail();
        $terkirim = $this->kirimKePelapor('Webinar edukasi bulan ini telah dibuka')->judul;

        $this->browse(function (Browser $browser) use ($admin, $terkirim) {
            $browser->loginAs($admin)
                ->visit('/admin/notifikasi-sistem')
                ->clickLink('Ubah')
                ->waitForText('Ubah')
                ->type('judul', 'Pemeliharaan sistem diperbarui')
                ->press('Simpan')
                ->waitForText('Pemeliharaan sistem diperbarui')
                ->screenshot('uat058_notifikasi_diubah');

            $browser->visit('/admin/notifikasi-sistem')->press('Tarik');
            $this->konfirmasiModal($browser);
            $browser->screenshot('uat058_notifikasi_ditarik');
        });

        $this->assertSame(0, DB::table('notifikasi')->where('judul', $terkirim)->count());
    }

    public function test_uat_059_pengguna_baca_tandai_dan_hapus_notifikasi(): void
    {
        $this->kirimKePelapor('Jadwal webinar baru');
        $this->kirimKePelapor('Webinar edukasi bulan ini telah dibuka');
        $uid = $this->pelapor()->user_id;
        $belum = fn () => DB::table('notifikasi')->where('user_id', $uid)->whereNull('read_at')->count();
        $awal = $belum();

        $this->browse(function (Browser $browser) use ($belum, $awal) {
            $browser->loginAs($this->pelapor())->visit('/notifikasi')->press('Tandai Dibaca')->pause(800);
            $this->assertSame($awal - 1, $belum());
            $browser->visit('/notifikasi')->press('Tandai Belum Dibaca')->pause(800);
            $this->assertSame($awal, $belum());
            $browser->visit('/notifikasi')->press('Tandai Dibaca')->pause(800)->visit('/notifikasi');
            $total = DB::table('notifikasi')->where('user_id', $this->pelapor()->user_id)->count();
            $browser->script("[...document.querySelectorAll('button')].filter(b => b.innerText.trim() === 'Hapus')[0].click();");
            $this->konfirmasiModal($browser);
            $browser->screenshot('uat059_setelah_hapus');
            $this->assertSame($total - 1, DB::table('notifikasi')->where('user_id', $this->pelapor()->user_id)->count());
        });
    }
}
