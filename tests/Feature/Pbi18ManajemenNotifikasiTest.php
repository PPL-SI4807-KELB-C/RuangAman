<?php

namespace Tests\Feature;

use App\Models\KegiatanEdukasi;
use App\Models\Notifikasi;
use App\Models\NotifikasiSistem;
use App\Models\PendaftaranKegiatan;
use App\Models\Role;
use App\Models\User;
use App\Services\NotifikasiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Pbi18ManajemenNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $konselor;

    private User $pelapor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $this->konselor = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $this->pelapor = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        // Mulai dari kondisi bersih (abaikan data contoh seeder).
        Notifikasi::query()->delete();
    }

    private function buatNotifikasi(User $user, array $atribut = []): Notifikasi
    {
        return Notifikasi::create(array_merge([
            'user_id' => $user->user_id,
            'judul' => 'Status laporan RA-TEST diperbarui',
            'pesan' => 'Status laporan RA-TEST berubah dari Pending menjadi Proses.',
            'tipe' => Notifikasi::TIPE_STATUS_BERUBAH,
        ], $atribut));
    }

    // ---------------------------------------------------------------
    // Akses & Read
    // ---------------------------------------------------------------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('notifikasi.index'))->assertRedirect(route('login'));
    }

    public function test_semua_peran_dapat_membuka_daftar_notifikasi(): void
    {
        foreach ([$this->admin, $this->konselor, $this->pelapor] as $user) {
            $this->actingAs($user)->get(route('notifikasi.index'))->assertOk()->assertSee('Notifikasi Saya');
        }
    }

    public function test_daftar_hanya_menampilkan_notifikasi_milik_sendiri(): void
    {
        $this->buatNotifikasi($this->pelapor, ['judul' => 'Milik Pelapor']);
        $this->buatNotifikasi($this->konselor, ['judul' => 'Milik Konselor']);

        $this->actingAs($this->pelapor)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('Milik Pelapor')
            ->assertDontSee('Milik Konselor');
    }

    public function test_filter_belum_dibaca_dan_sudah_dibaca(): void
    {
        $this->buatNotifikasi($this->pelapor, ['judul' => 'Notif Baru']);
        $this->buatNotifikasi($this->pelapor, ['judul' => 'Notif Lama', 'read_at' => now()]);

        $this->actingAs($this->pelapor)
            ->get(route('notifikasi.index', ['status' => 'belum-dibaca']))
            ->assertSee('Notif Baru')
            ->assertDontSee('Notif Lama');

        $this->actingAs($this->pelapor)
            ->get(route('notifikasi.index', ['status' => 'dibaca']))
            ->assertSee('Notif Lama')
            ->assertDontSee('Notif Baru');
    }

    public function test_membuka_detail_menandai_notifikasi_dibaca(): void
    {
        $notifikasi = $this->buatNotifikasi($this->pelapor);

        $this->actingAs($this->pelapor)
            ->get(route('notifikasi.show', $notifikasi))
            ->assertOk()
            ->assertSee($notifikasi->judul);

        $this->assertNotNull($notifikasi->fresh()->read_at);
    }

    public function test_navbar_menampilkan_jumlah_belum_dibaca(): void
    {
        $this->buatNotifikasi($this->pelapor);
        $this->buatNotifikasi($this->pelapor);

        $this->actingAs($this->pelapor)
            ->get(route('notifikasi.index'))
            ->assertSee('Notifikasi (2 belum dibaca)', false);
    }

    // ---------------------------------------------------------------
    // Update: tandai dibaca / belum dibaca
    // ---------------------------------------------------------------

    public function test_pengguna_dapat_menandai_dibaca_dan_belum_dibaca(): void
    {
        $notifikasi = $this->buatNotifikasi($this->pelapor);

        $this->actingAs($this->pelapor)
            ->patch(route('notifikasi.baca', $notifikasi))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNotNull($notifikasi->fresh()->read_at);

        $this->actingAs($this->pelapor)
            ->patch(route('notifikasi.belum-dibaca', $notifikasi))
            ->assertRedirect(route('notifikasi.index'));
        $this->assertNull($notifikasi->fresh()->read_at);
    }

    public function test_tandai_semua_dibaca_hanya_milik_sendiri(): void
    {
        $this->buatNotifikasi($this->pelapor);
        $this->buatNotifikasi($this->pelapor);
        $lain = $this->buatNotifikasi($this->konselor);

        $this->actingAs($this->pelapor)->patch(route('notifikasi.baca-semua'))->assertRedirect();

        $this->assertSame(0, Notifikasi::where('user_id', $this->pelapor->user_id)->whereNull('read_at')->count());
        $this->assertNull($lain->fresh()->read_at);
    }

    // ---------------------------------------------------------------
    // Delete
    // ---------------------------------------------------------------

    public function test_pengguna_dapat_menghapus_notifikasi_miliknya(): void
    {
        $notifikasi = $this->buatNotifikasi($this->pelapor);

        $this->actingAs($this->pelapor)
            ->delete(route('notifikasi.destroy', $notifikasi))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertDatabaseMissing('notifikasi', ['notifikasi_id' => $notifikasi->notifikasi_id]);
    }

    public function test_hapus_sudah_dibaca_tidak_menghapus_yang_belum_dibaca_atau_milik_orang_lain(): void
    {
        $dibaca = $this->buatNotifikasi($this->pelapor, ['read_at' => now()]);
        $belum = $this->buatNotifikasi($this->pelapor);
        $lain = $this->buatNotifikasi($this->konselor, ['read_at' => now()]);

        $this->actingAs($this->pelapor)->delete(route('notifikasi.hapus-dibaca'))->assertRedirect(route('notifikasi.index'));

        $this->assertDatabaseMissing('notifikasi', ['notifikasi_id' => $dibaca->notifikasi_id]);
        $this->assertDatabaseHas('notifikasi', ['notifikasi_id' => $belum->notifikasi_id]);
        $this->assertDatabaseHas('notifikasi', ['notifikasi_id' => $lain->notifikasi_id]);
    }

    // ---------------------------------------------------------------
    // Privasi: tidak bocor ke user lain
    // ---------------------------------------------------------------

    public function test_pengguna_tidak_dapat_mengakses_notifikasi_milik_orang_lain(): void
    {
        $milikKonselor = $this->buatNotifikasi($this->konselor);

        $this->actingAs($this->pelapor)->get(route('notifikasi.show', $milikKonselor))->assertForbidden();
        $this->actingAs($this->pelapor)->patch(route('notifikasi.baca', $milikKonselor))->assertForbidden();
        $this->actingAs($this->pelapor)->patch(route('notifikasi.belum-dibaca', $milikKonselor))->assertForbidden();
        $this->actingAs($this->pelapor)->delete(route('notifikasi.destroy', $milikKonselor))->assertForbidden();

        $this->assertDatabaseHas('notifikasi', ['notifikasi_id' => $milikKonselor->notifikasi_id, 'read_at' => null]);
    }

    // ---------------------------------------------------------------
    // Panel lonceng: baca & kelola tanpa pindah halaman (JSON)
    // ---------------------------------------------------------------

    public function test_navbar_memuat_panel_notifikasi_tanpa_tautan_detail(): void
    {
        $this->actingAs($this->pelapor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="panel-notifikasi"', false)
            ->assertSee('x-data="panelNotifikasi(', false);
    }

    public function test_panel_hanya_memuat_notifikasi_milik_sendiri_terbaru_dulu(): void
    {
        $lama = $this->buatNotifikasi($this->pelapor, ['judul' => 'Lama', 'created_at' => now()->subDay()]);
        $baru = $this->buatNotifikasi($this->pelapor, ['judul' => 'Baru', 'read_at' => now()]);
        $this->buatNotifikasi($this->konselor, ['judul' => 'Milik Konselor']);

        $this->actingAs($this->pelapor)
            ->getJson(route('notifikasi.panel'))
            ->assertOk()
            ->assertJsonPath('jumlah_belum_dibaca', 1)
            ->assertJsonCount(2, 'notifikasi')
            ->assertJsonPath('notifikasi.0.id', $baru->notifikasi_id)
            ->assertJsonPath('notifikasi.0.dibaca', true)
            ->assertJsonPath('notifikasi.1.id', $lama->notifikasi_id)
            ->assertJsonMissing(['judul' => 'Milik Konselor']);

        $this->actingAs($this->pelapor)
            ->getJson(route('notifikasi.panel', ['status' => 'belum-dibaca']))
            ->assertOk()
            ->assertJsonCount(1, 'notifikasi')
            ->assertJsonPath('notifikasi.0.id', $lama->notifikasi_id);
    }

    public function test_panel_dibatasi_jumlah_terbaru(): void
    {
        config(['notifikasi.jumlah_panel' => 3]);
        foreach (range(1, 5) as $i) {
            $this->buatNotifikasi($this->pelapor, ['judul' => "Notif {$i}"]);
        }

        $this->actingAs($this->pelapor)
            ->getJson(route('notifikasi.panel'))
            ->assertJsonCount(3, 'notifikasi')
            ->assertJsonPath('jumlah_belum_dibaca', 5);
    }

    public function test_aksi_panel_mengembalikan_json_tanpa_redirect(): void
    {
        $notifikasi = $this->buatNotifikasi($this->pelapor);
        $lain = $this->buatNotifikasi($this->pelapor);

        $this->actingAs($this->pelapor)
            ->patchJson(route('notifikasi.baca', $notifikasi))
            ->assertOk()
            ->assertJsonPath('notifikasi.dibaca', true)
            ->assertJsonPath('jumlah_belum_dibaca', 1);

        $this->actingAs($this->pelapor)
            ->patchJson(route('notifikasi.belum-dibaca', $notifikasi))
            ->assertOk()
            ->assertJsonPath('notifikasi.dibaca', false)
            ->assertJsonPath('jumlah_belum_dibaca', 2);

        $this->actingAs($this->pelapor)
            ->patchJson(route('notifikasi.baca-semua'))
            ->assertOk()
            ->assertJsonPath('jumlah_belum_dibaca', 0);

        $this->actingAs($this->pelapor)
            ->deleteJson(route('notifikasi.destroy', $lain))
            ->assertOk()
            ->assertJsonPath('pesan', 'Notifikasi berhasil dihapus.');

        $this->assertDatabaseMissing('notifikasi', ['notifikasi_id' => $lain->notifikasi_id]);
    }

    public function test_aksi_panel_tetap_menolak_notifikasi_milik_orang_lain(): void
    {
        $milikKonselor = $this->buatNotifikasi($this->konselor);

        $this->actingAs($this->pelapor)->patchJson(route('notifikasi.baca', $milikKonselor))->assertForbidden();
        $this->actingAs($this->pelapor)->deleteJson(route('notifikasi.destroy', $milikKonselor))->assertForbidden();

        $this->assertDatabaseHas('notifikasi', ['notifikasi_id' => $milikKonselor->notifikasi_id, 'read_at' => null]);
    }

    public function test_tamu_tidak_dapat_memuat_panel(): void
    {
        $this->getJson(route('notifikasi.panel'))->assertUnauthorized();
    }

    // ---------------------------------------------------------------
    // Notifikasi Sistem manual oleh Admin Kasus (Create/Update/Delete)
    // ---------------------------------------------------------------

    private function dataForm(array $atribut = []): array
    {
        return array_merge([
            'judul' => 'Pemeliharaan sistem',
            'pesan' => 'Layanan akan dipelihara malam ini.',
            'target' => NotifikasiSistem::TARGET_SEMUA,
            'waktu_kirim' => 'sekarang',
        ], $atribut);
    }

    private function buatTerjadwal(array $atribut = []): NotifikasiSistem
    {
        return NotifikasiSistem::create(array_merge([
            'dibuat_oleh' => $this->admin->user_id,
            'judul' => 'Kiriman terjadwal',
            'pesan' => 'Pesan terjadwal untuk semua pengguna.',
            'target' => NotifikasiSistem::TARGET_SEMUA,
            'status' => NotifikasiSistem::STATUS_TERJADWAL,
            'jadwal_kirim' => now()->addDay(),
        ], $atribut));
    }

    private function jumlahUserAktif(): int
    {
        return User::where('status', 'aktif')->count();
    }

    public function test_admin_dapat_membuka_halaman_kelola_notifikasi_sistem(): void
    {
        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.index'))
            ->assertOk()->assertSee('Notifikasi Sistem');
        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.create'))
            ->assertOk()->assertSee('Buat Notifikasi Sistem');
    }

    public function test_form_menyediakan_pencarian_pengguna_aktif_saja(): void
    {
        $nonaktif = User::factory()->create([
            'role_id' => $this->pelapor->role_id,
            'nama_tampilan' => 'Akun Nonaktif Uji',
            'status' => 'nonaktif',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.create'))->assertOk();

        $response->assertSee('id="cari_pengguna"', false)
            ->assertSee('Cari nama, email, atau role...')
            ->assertSee('name="target_user_id"', false)
            ->assertSee('Konselor Demo')
            ->assertSee($this->konselor->email)
            ->assertDontSee('Akun Nonaktif Uji')
            ->assertDontSee($nonaktif->email);
    }

    public function test_form_ubah_menampilkan_pengguna_yang_sudah_dipilih(): void
    {
        $kiriman = $this->buatTerjadwal([
            'target' => NotifikasiSistem::TARGET_USER,
            'target_user_id' => $this->konselor->user_id,
        ]);

        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.edit', $kiriman))
            ->assertOk()
            ->assertSee('id="cari_pengguna"', false)
            ->assertSee((string) $this->konselor->user_id);
    }

    public function test_admin_mengirim_notifikasi_ke_satu_pengguna(): void
    {
        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_USER,
            'target_user_id' => $this->pelapor->user_id,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $kiriman = NotifikasiSistem::where('judul', 'Pemeliharaan sistem')->firstOrFail();
        $this->assertTrue($kiriman->sudahTerkirim());
        $this->assertSame(1, $kiriman->jumlah_penerima);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->pelapor->user_id,
            'notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id,
            'tipe' => Notifikasi::TIPE_SISTEM,
        ]);
        $this->assertSame(1, Notifikasi::count());
    }

    public function test_admin_mengirim_notifikasi_ke_satu_role(): void
    {
        $roleKonselor = Role::where('nama_role', 'Konselor')->value('role_id');

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_ROLE,
            'target_role_id' => $roleKonselor,
        ]))->assertSessionHasNoErrors();

        $penerima = Notifikasi::pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains((int) $this->konselor->user_id, $penerima);
        $this->assertNotContains((int) $this->pelapor->user_id, $penerima);
        $this->assertNotContains((int) $this->admin->user_id, $penerima);
        $this->assertSame(User::where('role_id', $roleKonselor)->where('status', 'aktif')->count(), count($penerima));
    }

    public function test_admin_mengirim_notifikasi_ke_semua_pengguna_aktif(): void
    {
        $nonaktif = User::factory()->create(['role_id' => $this->pelapor->role_id, 'status' => 'nonaktif']);

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm())
            ->assertSessionHasNoErrors();

        $this->assertSame($this->jumlahUserAktif(), Notifikasi::count());
        $this->assertDatabaseMissing('notifikasi', ['user_id' => $nonaktif->user_id]);
        $this->actingAs($this->pelapor)->get(route('notifikasi.index'))->assertSee('Pemeliharaan sistem');
    }

    public function test_notifikasi_terjadwal_belum_terkirim_sampai_waktunya(): void
    {
        $jadwal = now()->addHours(2)->startOfMinute();

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'waktu_kirim' => 'terjadwal',
            'jadwal_kirim' => $jadwal->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();

        $kiriman = NotifikasiSistem::where('judul', 'Pemeliharaan sistem')->firstOrFail();
        $this->assertSame(NotifikasiSistem::STATUS_TERJADWAL, $kiriman->status);
        $this->assertSame(0, Notifikasi::count());

        Artisan::call('notifikasi:kirim-terjadwal');
        $this->assertSame(0, Notifikasi::count());

        $this->travelTo($jadwal->copy()->addMinute());
        Artisan::call('notifikasi:kirim-terjadwal');

        $this->assertTrue($kiriman->fresh()->sudahTerkirim());
        $this->assertSame($this->jumlahUserAktif(), Notifikasi::count());

        // Dijalankan ulang tidak mengirim dua kali.
        Artisan::call('notifikasi:kirim-terjadwal');
        $this->assertSame($this->jumlahUserAktif(), Notifikasi::count());
    }

    public function test_admin_dapat_mengubah_notifikasi_terjadwal(): void
    {
        $kiriman = $this->buatTerjadwal();

        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.edit', $kiriman))->assertOk();

        $this->actingAs($this->admin)->put(route('admin.notifikasi-sistem.update', $kiriman), $this->dataForm([
            'judul' => 'Judul diperbarui',
            'target' => NotifikasiSistem::TARGET_USER,
            'target_user_id' => $this->konselor->user_id,
            'waktu_kirim' => 'terjadwal',
            'jadwal_kirim' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();

        $kiriman->refresh();
        $this->assertSame('Judul diperbarui', $kiriman->judul);
        $this->assertSame((int) $this->konselor->user_id, (int) $kiriman->target_user_id);
        $this->assertSame(NotifikasiSistem::STATUS_TERJADWAL, $kiriman->status);
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_admin_dapat_mengirim_notifikasi_terjadwal_lebih_awal(): void
    {
        $kiriman = $this->buatTerjadwal([
            'target' => NotifikasiSistem::TARGET_USER,
            'target_user_id' => $this->pelapor->user_id,
        ]);

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.kirim', $kiriman))->assertRedirect();

        $this->assertTrue($kiriman->fresh()->sudahTerkirim());
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->pelapor->user_id, 'notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id]);
    }

    public function test_notifikasi_yang_sudah_terkirim_tidak_dapat_diubah(): void
    {
        $kiriman = $this->buatTerjadwal();
        app(NotifikasiService::class)->kirimNotifikasiSistem($kiriman);

        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.edit', $kiriman))->assertForbidden();
        $this->actingAs($this->admin)->put(route('admin.notifikasi-sistem.update', $kiriman), $this->dataForm(['judul' => 'Diubah']))
            ->assertForbidden();
        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.kirim', $kiriman))->assertForbidden();

        $this->assertSame('Kiriman terjadwal', $kiriman->fresh()->judul);
    }

    public function test_admin_dapat_menarik_notifikasi_terkirim_dari_semua_penerima(): void
    {
        $kiriman = $this->buatTerjadwal();
        app(NotifikasiService::class)->kirimNotifikasiSistem($kiriman);
        $lain = $this->buatNotifikasi($this->pelapor);
        $this->assertGreaterThan(1, Notifikasi::count());

        $this->actingAs($this->admin)->delete(route('admin.notifikasi-sistem.destroy', $kiriman))
            ->assertRedirect(route('admin.notifikasi-sistem.index'));

        $this->assertDatabaseMissing('notifikasi_sistem', ['notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id]);
        $this->assertDatabaseMissing('notifikasi', ['notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id]);
        // Notifikasi lain milik penerima tidak ikut terhapus.
        $this->assertDatabaseHas('notifikasi', ['notifikasi_id' => $lain->notifikasi_id]);
    }

    public function test_admin_dapat_menghapus_notifikasi_terjadwal(): void
    {
        $kiriman = $this->buatTerjadwal();

        $this->actingAs($this->admin)->delete(route('admin.notifikasi-sistem.destroy', $kiriman))->assertRedirect();

        $this->assertDatabaseMissing('notifikasi_sistem', ['notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id]);
    }

    /**
     * Membuat kegiatan dengan peserta berstatus tertentu, mengembalikan [kegiatan, user per status].
     *
     * @return array{0: KegiatanEdukasi, 1: array<string, User>}
     */
    private function buatKegiatanDenganPeserta(): array
    {
        $kegiatan = KegiatanEdukasi::create([
            'judul' => 'Webinar Uji Notifikasi',
            'deskripsi' => 'Kegiatan untuk pengujian notifikasi peserta.',
            'narasumber' => 'Narasumber Uji',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'tanggal_selesai' => now()->subDay()->toDateString(),
            'waktu_selesai' => '11:00',
            'metode' => KegiatanEdukasi::METODE_ONLINE,
            'kuota' => 50,
            'status' => KegiatanEdukasi::STATUS_SELESAI,
        ]);

        $peserta = [];
        foreach ([PendaftaranKegiatan::STATUS_AKTIF, PendaftaranKegiatan::STATUS_HADIR, PendaftaranKegiatan::STATUS_TIDAK_HADIR, PendaftaranKegiatan::STATUS_DIBATALKAN] as $status) {
            $peserta[$status] = User::factory()->create(['role_id' => $this->pelapor->role_id, 'status' => 'aktif']);
            PendaftaranKegiatan::create([
                'kegiatan_id' => $kegiatan->kegiatan_id,
                'user_id' => $peserta[$status]->user_id,
                'status_pendaftaran' => $status,
            ]);
        }

        return [$kegiatan, $peserta];
    }

    /**
     * @return list<int>
     */
    private function penerimaKiriman(string $judul): array
    {
        $id = NotifikasiSistem::where('judul', $judul)->value('notifikasi_sistem_id');

        return Notifikasi::where('notifikasi_sistem_id', $id)->pluck('user_id')->map(fn ($u) => (int) $u)->sort()->values()->all();
    }

    public function test_admin_mengirim_notifikasi_ke_semua_peserta_kegiatan(): void
    {
        [$kegiatan, $peserta] = $this->buatKegiatanDenganPeserta();

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'judul' => 'Info peserta',
            'target' => NotifikasiSistem::TARGET_KEGIATAN,
            'target_kegiatan_id' => $kegiatan->kegiatan_id,
            'target_status_peserta' => NotifikasiSistem::PESERTA_TERDAFTAR,
        ]))->assertSessionHasNoErrors();

        $harapan = collect([PendaftaranKegiatan::STATUS_AKTIF, PendaftaranKegiatan::STATUS_HADIR, PendaftaranKegiatan::STATUS_TIDAK_HADIR])
            ->map(fn ($s) => (int) $peserta[$s]->user_id)->sort()->values()->all();

        // Peserta yang membatalkan pendaftaran dan pengguna lain tidak menerima.
        $this->assertSame($harapan, $this->penerimaKiriman('Info peserta'));
        $this->assertStringContainsString('Webinar Uji Notifikasi', NotifikasiSistem::where('judul', 'Info peserta')->first()->targetLabel());
    }

    public function test_admin_mengirim_notifikasi_hanya_ke_peserta_yang_hadir_atau_tidak_hadir(): void
    {
        [$kegiatan, $peserta] = $this->buatKegiatanDenganPeserta();
        $nonaktif = $peserta[PendaftaranKegiatan::STATUS_HADIR];

        foreach ([NotifikasiSistem::PESERTA_HADIR => PendaftaranKegiatan::STATUS_HADIR, NotifikasiSistem::PESERTA_TIDAK_HADIR => PendaftaranKegiatan::STATUS_TIDAK_HADIR] as $kelompok => $status) {
            $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
                'judul' => "Kelompok {$kelompok}",
                'target' => NotifikasiSistem::TARGET_KEGIATAN,
                'target_kegiatan_id' => $kegiatan->kegiatan_id,
                'target_status_peserta' => $kelompok,
            ]))->assertSessionHasNoErrors();

            $this->assertSame([(int) $peserta[$status]->user_id], $this->penerimaKiriman("Kelompok {$kelompok}"));
        }

        // Peserta yang akunnya nonaktif tidak menerima.
        $nonaktif->update(['status' => 'nonaktif']);
        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'judul' => 'Hadir setelah nonaktif',
            'target' => NotifikasiSistem::TARGET_KEGIATAN,
            'target_kegiatan_id' => $kegiatan->kegiatan_id,
            'target_status_peserta' => NotifikasiSistem::PESERTA_HADIR,
        ]))->assertSessionHasNoErrors();
        $this->assertSame([], $this->penerimaKiriman('Hadir setelah nonaktif'));
    }

    public function test_form_menampilkan_pilihan_kegiatan_dan_validasinya(): void
    {
        [$kegiatan] = $this->buatKegiatanDenganPeserta();

        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.create'))
            ->assertOk()
            ->assertSee('Peserta Kegiatan')
            ->assertSee('Webinar Uji Notifikasi')
            ->assertSee('3 peserta')
            ->assertSee('Hanya yang hadir');

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_KEGIATAN,
        ]))->assertSessionHasErrors(['target_kegiatan_id', 'target_status_peserta']);

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_KEGIATAN,
            'target_kegiatan_id' => $kegiatan->kegiatan_id,
            'target_status_peserta' => 'dibatalkan',
        ]))->assertSessionHasErrors('target_status_peserta');
    }

    public function test_notifikasi_terjadwal_ke_peserta_kegiatan_dapat_diubah(): void
    {
        [$kegiatan, $peserta] = $this->buatKegiatanDenganPeserta();
        $kiriman = $this->buatTerjadwal([
            'target' => NotifikasiSistem::TARGET_KEGIATAN,
            'target_kegiatan_id' => $kegiatan->kegiatan_id,
            'target_status_peserta' => NotifikasiSistem::PESERTA_TERDAFTAR,
        ]);

        $this->actingAs($this->admin)->get(route('admin.notifikasi-sistem.show', $kiriman))
            ->assertOk()->assertSee('Webinar Uji Notifikasi')->assertSee('3 pengguna aktif');

        $this->actingAs($this->admin)->put(route('admin.notifikasi-sistem.update', $kiriman), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_SEMUA,
            'target_kegiatan_id' => $kegiatan->kegiatan_id,
            'target_status_peserta' => NotifikasiSistem::PESERTA_HADIR,
            'waktu_kirim' => 'terjadwal',
            'jadwal_kirim' => now()->addDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasNoErrors();

        // Pindah ke target lain mengosongkan data kegiatan.
        $kiriman->refresh();
        $this->assertNull($kiriman->target_kegiatan_id);
        $this->assertNull($kiriman->target_status_peserta);
    }

    public function test_validasi_form_notifikasi_sistem(): void
    {
        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), [
            'judul' => '',
            'pesan' => '',
            'target' => 'tidak-valid',
            'waktu_kirim' => 'sekarang',
        ])->assertSessionHasErrors(['judul', 'pesan', 'target']);

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_USER,
        ]))->assertSessionHasErrors('target_user_id');

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'target' => NotifikasiSistem::TARGET_ROLE,
        ]))->assertSessionHasErrors('target_role_id');

        $this->actingAs($this->admin)->post(route('admin.notifikasi-sistem.store'), $this->dataForm([
            'waktu_kirim' => 'terjadwal',
            'jadwal_kirim' => now()->subHour()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors('jadwal_kirim');

        $this->assertSame(0, NotifikasiSistem::where('judul', 'Pemeliharaan sistem')->count());
    }

    public function test_selain_admin_kasus_tidak_dapat_mengelola_notifikasi_sistem(): void
    {
        $kiriman = $this->buatTerjadwal();

        foreach ([$this->pelapor, $this->konselor] as $user) {
            $this->actingAs($user)->get(route('admin.notifikasi-sistem.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.notifikasi-sistem.create'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.notifikasi-sistem.store'), $this->dataForm())->assertForbidden();
            $this->actingAs($user)->get(route('admin.notifikasi-sistem.show', $kiriman))->assertForbidden();
            $this->actingAs($user)->get(route('admin.notifikasi-sistem.edit', $kiriman))->assertForbidden();
            $this->actingAs($user)->put(route('admin.notifikasi-sistem.update', $kiriman), $this->dataForm())->assertForbidden();
            $this->actingAs($user)->post(route('admin.notifikasi-sistem.kirim', $kiriman))->assertForbidden();
            $this->actingAs($user)->delete(route('admin.notifikasi-sistem.destroy', $kiriman))->assertForbidden();
        }

        $this->assertSame('Kiriman terjadwal', $kiriman->fresh()->judul);
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_tamu_diarahkan_ke_login_pada_halaman_notifikasi_sistem(): void
    {
        $kiriman = $this->buatTerjadwal();

        $this->get(route('admin.notifikasi-sistem.index'))->assertRedirect(route('login'));
        $this->get(route('admin.notifikasi-sistem.create'))->assertRedirect(route('login'));
        $this->post(route('admin.notifikasi-sistem.store'), $this->dataForm())->assertRedirect(route('login'));
        $this->get(route('admin.notifikasi-sistem.edit', $kiriman))->assertRedirect(route('login'));
        $this->put(route('admin.notifikasi-sistem.update', $kiriman), $this->dataForm())->assertRedirect(route('login'));
        $this->delete(route('admin.notifikasi-sistem.destroy', $kiriman))->assertRedirect(route('login'));

        $this->assertDatabaseHas('notifikasi_sistem', ['notifikasi_sistem_id' => $kiriman->notifikasi_sistem_id]);
    }

    public function test_email_dikirim_hanya_bila_diaktifkan(): void
    {
        // MAIL_MAILER=array pada phpunit.xml: email tersimpan di transport array.
        $transport = Mail::mailer()->getSymfonyTransport();
        $target = ['target' => NotifikasiSistem::TARGET_USER, 'target_user_id' => $this->konselor->user_id];

        config(['notifikasi.kirim_email' => false]);
        app(NotifikasiService::class)->kirimNotifikasiSistem($this->buatTerjadwal($target));
        $this->assertCount(0, $transport->messages());

        config(['notifikasi.kirim_email' => true]);
        app(NotifikasiService::class)->kirimNotifikasiSistem($this->buatTerjadwal($target + ['judul' => 'Rahasia RA-TEST-0405']));
        $this->assertCount(1, $transport->messages());

        $email = $transport->messages()->first()->getOriginalMessage();
        $this->assertSame($this->konselor->email, $email->getTo()[0]->getAddress());
        // Isi email generik: tidak memuat judul/isi notifikasi.
        $this->assertStringNotContainsString('RA-TEST-0405', $email->getTextBody());
    }

    public function test_seeder_menyediakan_notifikasi_sistem_terjadwal_tanpa_mengisi_kotak_notifikasi(): void
    {
        $this->assertDatabaseHas('notifikasi_sistem', ['status' => NotifikasiSistem::STATUS_TERJADWAL]);
    }
}
