<?php

namespace Tests\Browser;

use App\Models\JadwalKonseling;
use App\Models\Konselor;
use App\Models\LaporanKasus;
use App\Models\PenangananKasus;
use App\Models\Role;
use App\Models\SesiKonseling;
use App\Models\StatusKasus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) untuk modul Konseling milik Altaf:
 *  - PBI-13 (Data Konselor/Psikolog): UAT-029, UAT-030, UAT-031
 *  - PBI-14 (Manajemen Jadwal Konseling): UAT-032, UAT-033, UAT-034, UAT-035, UAT-036
 *  - PBI-15 (Manajemen Sesi Konseling): UAT-037, UAT-038
 * Partisi input yang diuji:
 *  - Hak akses tiap peran (Admin Kasus, Konselor, Pelapor) & isolasi data milik konselor lain
 *  - Perubahan status ketersediaan konselor & biodata profil mandiri
 *  - CRUD slot jadwal online/offline, penolakan slot bentrok pada jam mulai sama
 *  - Pemesanan & pembatalan slot oleh Pelapor tanpa kebocoran data mentah sebelum dipesan
 *  - Pencatatan sesi & tampilan riwayat sesuai peran
 * Data uji memakai DatabaseSeeder pada database SQLite lokal khusus Dusk (password: "password").
 */
class KonselingTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun dan profil konselor uji tersedia. */
    protected $seed = true;

    private function setFieldValue(Browser $browser, string $name, string $value): void
    {
        $jsonValue = json_encode($value, JSON_THROW_ON_ERROR);

        $browser->script("
            const el = document.querySelector('[name=\"{$name}\"]');
            if (el) {
                el.value = {$jsonValue};
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ");
    }

    public function test_uat_029_admin_melihat_dan_mengubah_data_konselor(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $maya = Konselor::where('nama', 'Maya Larasati, M.Psi.')->firstOrFail();

        $this->browse(function (Browser $browser) use ($admin, $maya) {
            $browser->loginAs($admin)
                ->visit('/admin/konselor')
                ->waitForText('Maya Larasati, M.Psi.')
                ->clickLink('Maya Larasati, M.Psi.')
                ->waitForLocation("/admin/konselor/{$maya->konselor_id}")
                ->clickLink('Ubah Data')
                ->waitForLocation("/admin/konselor/{$maya->konselor_id}/edit")
                ->clear('spesialisasi')
                ->type('spesialisasi', 'Trauma & Pemulihan Penyintas KBG')
                ->select('status', Konselor::STATUS_AKTIF)
                ->press('Simpan Perubahan')
                ->waitForLocation("/admin/konselor/{$maya->konselor_id}")
                ->waitForText('berhasil diperbarui.')
                ->assertSee('Trauma & Pemulihan Penyintas KBG')
                ->assertSee('Aktif (Menerima Jadwal)')
                ->screenshot('uat029_pbi13_ubah_konselor');
        });

        $maya->refresh();
        $this->assertSame('Trauma & Pemulihan Penyintas KBG', $maya->spesialisasi);
        $this->assertSame(Konselor::STATUS_AKTIF, $maya->status);
    }

    public function test_uat_030_admin_menambah_konselor_baru(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $roleKonselor = Role::where('nama_role', 'Konselor')->firstOrFail();

        $akunBaru = User::query()->create([
            'role_id' => $roleKonselor->role_id,
            'nama_tampilan' => 'Dr. Sinta Dewi',
            'email' => 'konselor.sinta@ruangaman.test',
            'password_hash' => 'password',
            'status' => 'aktif',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $akunBaru) {
            $browser->loginAs($admin)
                ->visit('/admin/konselor/create')
                ->waitForText('Tambah Data Konselor / Psikolog')
                ->select('user_id', (string) $akunBaru->user_id)
                ->type('nama', 'Dr. Sinta Dewi, M.Psi.')
                ->type('spesialisasi', 'Konseling Trauma & Keluarga')
                ->type('bio', 'Tenaga psikolog baru untuk pendampingan penyintas secara suportif.')
                ->select('status', Konselor::STATUS_AKTIF)
                ->press('Simpan Data Konselor')
                ->waitForText('berhasil ditambahkan.')
                ->assertSee('Dr. Sinta Dewi, M.Psi.')
                ->assertSee('Konseling Trauma & Keluarga')
                ->screenshot('uat030_pbi13_tambah_konselor');
        });

        $this->assertDatabaseHas('konselor', [
            'user_id' => $akunBaru->user_id,
            'nama' => 'Dr. Sinta Dewi, M.Psi.',
            'status' => Konselor::STATUS_AKTIF,
        ]);
    }

    public function test_uat_031_konselor_mengubah_profil_sendiri(): void
    {
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();

        $this->browse(function (Browser $browser) use ($konselorUser) {
            $browser->loginAs($konselorUser)
                ->visit('/konselor/profil')
                ->waitForText('Profil Konselor Saya')
                ->clear('spesialisasi')
                ->type('spesialisasi', 'Psikologi Klinis & Pendampingan KBG')
                ->clear('bio')
                ->type('bio', 'Biodata profesional konselor diperbarui melalui pengujian UAT Dusk.')
                ->press('Simpan Perubahan Profil')
                ->waitForText('berhasil diperbarui')
                ->assertInputValue('spesialisasi', 'Psikologi Klinis & Pendampingan KBG')
                ->screenshot('uat031_pbi13_profil_konselor');
        });

        $this->assertDatabaseHas('konselor', [
            'user_id' => $konselorUser->user_id,
            'spesialisasi' => 'Psikologi Klinis & Pendampingan KBG',
        ]);
    }

    public function test_uat_032_admin_crud_jadwal_konseling(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $konselorAktif = Konselor::where('user_id', $konselorUser->user_id)->firstOrFail();
        $tanggalSlot = now()->addDay()->format('Y-m-d');

        $this->browse(function (Browser $browser) use ($admin, $konselorAktif, $tanggalSlot) {
            // 1-2. Buka /admin/jadwal-konseling lalu tambah slot online
            $browser->loginAs($admin)
                ->visit('/admin/jadwal-konseling')
                ->waitForText('Manajemen Jadwal Konseling')
                ->clickLink('Tambah Slot Jadwal')
                ->waitForLocation('/admin/jadwal-konseling/create')
                ->select('konselor_id', (string) $konselorAktif->konselor_id);

            $this->setFieldValue($browser, 'tanggal', $tanggalSlot);
            $this->setFieldValue($browser, 'waktu_mulai', '10:00');
            $this->setFieldValue($browser, 'waktu_selesai', '11:00');

            $browser->select('metode', JadwalKonseling::METODE_ONLINE)
                ->type('lokasi_atau_tautan', 'https://meet.ruangaman.test/uat-032-online')
                ->press('Simpan Slot Jadwal')
                ->waitForText('berhasil ditambahkan.')
                ->assertSee('https://meet.ruangaman.test/uat-032-online');

            // Tambah slot offline
            $browser->visit('/admin/jadwal-konseling/create')
                ->select('konselor_id', (string) $konselorAktif->konselor_id);

            $this->setFieldValue($browser, 'tanggal', $tanggalSlot);
            $this->setFieldValue($browser, 'waktu_mulai', '13:00');
            $this->setFieldValue($browser, 'waktu_selesai', '14:00');

            $browser->select('metode', JadwalKonseling::METODE_OFFLINE)
                ->type('lokasi_atau_tautan', 'Ruang Konseling Melati Lt. 2')
                ->press('Simpan Slot Jadwal')
                ->waitForText('berhasil ditambahkan.')
                ->assertSee('Ruang Konseling Melati Lt. 2')
                ->screenshot('uat032_pbi14_admin_tambah');

            // 3. Ubah slot offline
            $browser->clickLink('Ubah Slot')
                ->waitForText('Ubah Slot Jadwal Konseling')
                ->clear('lokasi_atau_tautan')
                ->type('lokasi_atau_tautan', 'Ruang Konseling Anggrek Lt. 3');

            $this->setFieldValue($browser, 'waktu_selesai', '14:30');

            $browser->press('Simpan Perubahan')
                ->waitForText('Slot jadwal konseling berhasil diperbarui.')
                ->assertSee('Ruang Konseling Anggrek Lt. 3')
                ->screenshot('uat032_pbi14_admin_ubah');

            // 4. Hapus slot offline
            $browser->press('Hapus Permanen')
                ->waitForText('Ya, Hapus Permanen')
                ->press('Ya, Hapus Permanen')
                ->waitForLocation('/admin/jadwal-konseling')
                ->waitForText('Slot jadwal konseling berhasil dihapus permanen.')
                ->screenshot('uat032_pbi14_admin_hapus');
        });

        $this->assertDatabaseHas('jadwal_konseling', [
            'konselor_id' => $konselorAktif->konselor_id,
            'metode' => JadwalKonseling::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/uat-032-online',
        ]);

        $this->assertDatabaseMissing('jadwal_konseling', [
            'konselor_id' => $konselorAktif->konselor_id,
            'lokasi_atau_tautan' => 'Ruang Konseling Anggrek Lt. 3',
        ]);
    }

    public function test_uat_033_konselor_crud_jadwal_miliknya(): void
    {
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $bagasUser = User::where('email', 'konselor.bagas@ruangaman.test')->firstOrFail();
        $konselorBagas = Konselor::where('user_id', $bagasUser->user_id)->firstOrFail();

        $slotMilikLain = JadwalKonseling::query()->create([
            'konselor_id' => $konselorBagas->konselor_id,
            'user_id' => null,
            'tanggal' => now()->addDays(7)->toDateString(),
            'waktu_mulai' => '15:00:00',
            'waktu_selesai' => '16:00:00',
            'metode' => JadwalKonseling::METODE_OFFLINE,
            'lokasi_atau_tautan' => 'Ruang Rahasia Konselor Lain',
            'status' => JadwalKonseling::STATUS_TERSEDIA,
        ]);

        $tanggalSendiri = now()->addDays(3)->format('Y-m-d');

        $this->browse(function (Browser $browser) use ($konselorUser, $slotMilikLain, $tanggalSendiri) {
            // 1-2. Konselor buka /konselor/jadwal dan tambah slot
            $browser->loginAs($konselorUser)
                ->visit('/konselor/jadwal')
                ->waitForText('Jadwal Konseling Saya')
                ->assertDontSee('Ruang Rahasia Konselor Lain')
                ->clickLink('Buka Slot Baru')
                ->waitForLocation('/konselor/jadwal/create');

            $this->setFieldValue($browser, 'tanggal', $tanggalSendiri);
            $this->setFieldValue($browser, 'waktu_mulai', '09:00');
            $this->setFieldValue($browser, 'waktu_selesai', '10:00');

            $browser->select('metode', JadwalKonseling::METODE_ONLINE)
                ->type('lokasi_atau_tautan', 'https://meet.ruangaman.test/konselor-uat033')
                ->press('Simpan Slot Jadwal')
                ->waitForText('berhasil dibuka.')
                ->assertSee('https://meet.ruangaman.test/konselor-uat033');

            // 3. Ubah slot milik sendiri
            $browser->clickLink('Ubah Slot')
                ->waitForText('Ubah Slot Jadwal Konseling')
                ->clear('lokasi_atau_tautan')
                ->type('lokasi_atau_tautan', 'https://meet.ruangaman.test/konselor-uat033-update')
                ->press('Simpan Perubahan')
                ->waitForText('Slot jadwal konseling berhasil diperbarui.')
                ->assertSee('https://meet.ruangaman.test/konselor-uat033-update')
                ->screenshot('uat033_pbi14_konselor_ubah');

            // 4. Hapus slot milik sendiri
            $browser->press('Hapus Permanen')
                ->waitForText('Ya, Hapus Permanen')
                ->press('Ya, Hapus Permanen')
                ->waitForLocation('/konselor/jadwal')
                ->waitForText('Slot jadwal konseling berhasil dihapus permanen.');

            // Tidak boleh mengakses atau mengubah slot milik konselor lain
            $browser->visit("/konselor/jadwal/{$slotMilikLain->jadwal_id}")
                ->assertSee('This action is unauthorized.')
                ->screenshot('uat033_pbi14_tolak_konselor_lain');
        });

        $this->assertDatabaseHas('jadwal_konseling', ['jadwal_id' => $slotMilikLain->jadwal_id]);
        $this->assertDatabaseMissing('jadwal_konseling', ['lokasi_atau_tautan' => 'https://meet.ruangaman.test/konselor-uat033-update']);
    }

    public function test_uat_034_tolak_slot_ganda_yang_bentrok(): void
    {
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $konselorAktif = Konselor::where('user_id', $konselorUser->user_id)->firstOrFail();
        $tanggalBentrok = now()->addDays(4)->format('Y-m-d');

        JadwalKonseling::query()->create([
            'konselor_id' => $konselorAktif->konselor_id,
            'user_id' => null,
            'tanggal' => $tanggalBentrok,
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '11:00:00',
            'metode' => JadwalKonseling::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/slot-pertama',
            'status' => JadwalKonseling::STATUS_TERSEDIA,
        ]);

        $this->browse(function (Browser $browser) use ($konselorUser, $tanggalBentrok) {
            $browser->loginAs($konselorUser)
                ->visit('/konselor/jadwal/create')
                ->waitForText('Buka Slot Jadwal Konseling');

            $this->setFieldValue($browser, 'tanggal', $tanggalBentrok);
            $this->setFieldValue($browser, 'waktu_mulai', '10:00');
            $this->setFieldValue($browser, 'waktu_selesai', '11:00');

            $browser->select('metode', JadwalKonseling::METODE_OFFLINE)
                ->type('lokasi_atau_tautan', 'Ruang Bentrok')
                ->press('Simpan Slot Jadwal')
                ->waitForText('Konselor sudah memiliki slot jadwal pada tanggal dan waktu mulai tersebut.')
                ->assertPathIs('/konselor/jadwal/create')
                ->screenshot('uat034_pbi14_slot_bentrok');
        });

        $this->assertDatabaseCount('jadwal_konseling', 1);
    }

    public function test_uat_035_pelapor_memesan_slot_konseling(): void
    {
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $konselorAktif = Konselor::where('user_id', $konselorUser->user_id)->firstOrFail();

        $slot = JadwalKonseling::query()->create([
            'konselor_id' => $konselorAktif->konselor_id,
            'user_id' => null,
            'tanggal' => now()->addDays(5)->toDateString(),
            'waktu_mulai' => '14:00:00',
            'waktu_selesai' => '15:00:00',
            'metode' => JadwalKonseling::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/tautan-rahasia-uat035',
            'status' => JadwalKonseling::STATUS_TERSEDIA,
        ]);

        $this->browse(function (Browser $browser) use ($pelapor) {
            $browser->loginAs($pelapor)
                ->visit('/konseling')
                ->waitForText('Pesan Jadwal Konseling')
                ->assertSee('14:00–15:00 WIB')
                ->assertDontSee('tautan-rahasia-uat035')
                ->assertDontSee('"jadwal_id"')
                ->assertDontSee('"konselor_id"')
                ->press('Pesan Sesi Ini')
                ->waitForLocation('/konseling/jadwal-saya')
                ->waitForText('berhasil dipesan.')
                ->assertSee('https://meet.ruangaman.test/tautan-rahasia-uat035')
                ->screenshot('uat035_pbi14_pesan_slot');
        });

        $slot->refresh();
        $this->assertSame(JadwalKonseling::STATUS_DIPESAN, $slot->status);
        $this->assertSame($pelapor->user_id, $slot->user_id);
    }

    public function test_uat_036_pelapor_melihat_dan_membatalkan_jadwal(): void
    {
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $konselorAktif = Konselor::where('user_id', $konselorUser->user_id)->firstOrFail();

        $slot = JadwalKonseling::query()->create([
            'konselor_id' => $konselorAktif->konselor_id,
            'user_id' => $pelapor->user_id,
            'tanggal' => now()->addDays(6)->toDateString(),
            'waktu_mulai' => '15:00:00',
            'waktu_selesai' => '16:00:00',
            'metode' => JadwalKonseling::METODE_OFFLINE,
            'lokasi_atau_tautan' => 'Ruang Konseling UAT-036',
            'status' => JadwalKonseling::STATUS_DIPESAN,
        ]);

        $this->browse(function (Browser $browser) use ($pelapor) {
            $browser->loginAs($pelapor)
                ->visit('/konseling/jadwal-saya')
                ->waitForText('Jadwal Konseling Saya')
                ->assertSee('Ruang Konseling UAT-036')
                ->assertSee('Dipesan')
                ->press('Batalkan')
                ->waitForText('Ya, Batalkan Jadwal')
                ->press('Ya, Batalkan Jadwal')
                ->waitForText('berhasil dibatalkan. Slot kini tersedia kembali.')
                ->screenshot('uat036_pbi14_batal_jadwal');
        });

        $slot->refresh();
        $this->assertSame(JadwalKonseling::STATUS_TERSEDIA, $slot->status);
        $this->assertNull($slot->user_id);
    }

    /**
     * PBI-15 (setelah PR #26): sesi konseling dicatat untuk laporan kasus yang ditugaskan
     * ke konselor. Helper ini menyiapkan laporan beserta penugasannya.
     */
    private function laporanDitugaskanKe(User $konselorUser, string $kode): LaporanKasus
    {
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $laporan = LaporanKasus::query()->create([
            'user_id' => $pelapor->user_id,
            'status_id' => StatusKasus::where('nama_status', 'Proses')->value('status_id'),
            'kode_laporan' => $kode,
            'judul' => 'Laporan Uji '.$kode,
            'kategori_kekerasan' => 'Psikis',
            'lokasi_kejadian' => 'Bandung',
            'kronologi' => 'Kronologi laporan uji untuk pengujian UAT sesi konseling.',
            'waktu_kejadian' => now()->subDays(3),
            'tingkat_urgensi' => 'sedang',
            'mode_anonim' => true,
        ]);

        PenangananKasus::query()->create([
            'laporan_id' => $laporan->laporan_id,
            'petugas_id' => $konselorUser->user_id,
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
        ]);

        return $laporan;
    }

    public function test_uat_037_konselor_mencatat_sesi_konseling(): void
    {
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();
        $konselorAktif = Konselor::where('user_id', $konselorUser->user_id)->firstOrFail();
        $laporan = $this->laporanDitugaskanKe($konselorUser, 'RA-2026-UAT037');

        // Jadwal yang bisa ditautkan: berstatus dipesan dan tanggalnya hari ini atau sudah lewat
        $jadwal = JadwalKonseling::query()->create([
            'konselor_id' => $konselorAktif->konselor_id,
            'user_id' => $pelapor->user_id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '11:00:00',
            'waktu_selesai' => '12:00:00',
            'metode' => JadwalKonseling::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/sesi-uat037',
            'status' => JadwalKonseling::STATUS_DIPESAN,
        ]);

        $this->browse(function (Browser $browser) use ($konselorUser, $jadwal, $laporan) {
            $browser->loginAs($konselorUser)
                ->visit('/sesi-konseling/create')
                ->waitForText('Catat Sesi Konseling')
                ->select('laporan_id', (string) $laporan->laporan_id)
                ->select('jadwal_id', (string) $jadwal->jadwal_id)
                ->type('catatan', 'Sesi konseling pertama berjalan aman, penyintas menyampaikan kondisi terkini.')
                ->type('hasil', 'Rekomendasi sesi lanjutan minggu depan dan pemantauan berkala.')
                ->press('Simpan Catatan Sesi')
                ->waitForText('Catatan sesi konseling berhasil disimpan.')
                ->assertSee('Sesi konseling pertama berjalan aman')
                ->assertDontSee('pelapor@ruangaman.test')
                ->screenshot('uat037_pbi15_catat_sesi');
        });

        $this->assertDatabaseHas('sesi_konseling', [
            'laporan_id' => $laporan->laporan_id,
            'konselor_id' => $konselorAktif->konselor_id,
            'jadwal_id' => $jadwal->jadwal_id,
            'catatan' => 'Sesi konseling pertama berjalan aman, penyintas menyampaikan kondisi terkini.',
        ]);
        $this->assertSame(JadwalKonseling::STATUS_SELESAI, $jadwal->refresh()->status);
    }

    public function test_uat_038_melihat_riwayat_sesi_konseling(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $bagasUser = User::where('email', 'konselor.bagas@ruangaman.test')->firstOrFail();
        $pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $konselorRina = Konselor::where('user_id', $konselorUser->user_id)->firstOrFail();
        $konselorBagas = Konselor::where('user_id', $bagasUser->user_id)->firstOrFail();

        $jadwalRina = JadwalKonseling::query()->create([
            'konselor_id' => $konselorRina->konselor_id,
            'user_id' => $pelapor->user_id,
            'tanggal' => now()->addDays(1)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '10:00:00',
            'metode' => JadwalKonseling::METODE_ONLINE,
            'status' => JadwalKonseling::STATUS_SELESAI,
        ]);

        $jadwalBagas = JadwalKonseling::query()->create([
            'konselor_id' => $konselorBagas->konselor_id,
            'user_id' => $pelapor->user_id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '14:00:00',
            'metode' => JadwalKonseling::METODE_OFFLINE,
            'status' => JadwalKonseling::STATUS_SELESAI,
        ]);

        $laporanRina = $this->laporanDitugaskanKe($konselorUser, 'RA-2026-UAT038A');
        $laporanBagas = $this->laporanDitugaskanKe($bagasUser, 'RA-2026-UAT038B');

        $sesiRina = SesiKonseling::query()->create([
            'laporan_id' => $laporanRina->laporan_id,
            'konselor_id' => $konselorRina->konselor_id,
            'jadwal_id' => $jadwalRina->jadwal_id,
            'catatan' => 'Catatan riwayat sesi milik Konselor Rina.',
            'hasil' => 'Rekomendasi pemulihan tahap awal.',
        ]);

        $sesiBagas = SesiKonseling::query()->create([
            'laporan_id' => $laporanBagas->laporan_id,
            'konselor_id' => $konselorBagas->konselor_id,
            'jadwal_id' => $jadwalBagas->jadwal_id,
            'catatan' => 'Catatan riwayat sesi rahasia milik Konselor Bagas.',
            'hasil' => 'Rekomendasi lanjutan khusus.',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $konselorUser, $pelapor, $sesiRina, $sesiBagas) {
            // Admin Kasus melihat seluruh sesi dan detailnya
            $browser->loginAs($admin)
                ->visit('/sesi-konseling')
                ->waitForText('Manajemen Sesi Konseling')
                ->assertSee('Catatan riwayat sesi milik Konselor Rina.')
                ->assertSee('Catatan riwayat sesi rahasia milik Konselor Bagas.')
                ->visit("/sesi-konseling/{$sesiBagas->sesi_id}")
                ->waitForText('Detail Catatan Sesi Konseling')
                ->assertSee('Catatan riwayat sesi rahasia milik Konselor Bagas.')
                ->screenshot('uat038_pbi15_admin_riwayat');

            // Konselor hanya melihat sesi miliknya & ditolak 403 saat membuka sesi konselor lain
            $browser->loginAs($konselorUser)
                ->visit('/sesi-konseling')
                ->waitForText('Manajemen Sesi Konseling')
                ->assertSee('Catatan riwayat sesi milik Konselor Rina.')
                ->assertDontSee('Catatan riwayat sesi rahasia milik Konselor Bagas.')
                ->visit("/sesi-konseling/{$sesiRina->sesi_id}")
                ->waitForText('Detail Catatan Sesi Konseling')
                ->assertSee('Catatan riwayat sesi milik Konselor Rina.')
                ->visit("/sesi-konseling/{$sesiBagas->sesi_id}")
                ->assertSee('This action is unauthorized.')
                ->screenshot('uat038_pbi15_konselor_riwayat');

            // Pelapor ditolak membuka daftar sesi konseling
            $browser->loginAs($pelapor)
                ->visit('/sesi-konseling')
                ->assertSee('Akses ditolak');
        });
    }
}
