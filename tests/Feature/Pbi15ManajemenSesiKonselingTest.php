<?php

namespace Tests\Feature;

use App\Models\Konselor;
use App\Models\LaporanKasus;
use App\Models\PenangananKasus;
use App\Models\SesiKonseling;
use App\Models\StatusKasus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Pbi15ManajemenSesiKonselingTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private User $konselorUser;

    private User $konselorLainUser;

    private User $pelaporUser;

    private Konselor $konselorAktif;

    private Konselor $konselorLain;

    private StatusKasus $statusProses;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->adminUser = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $this->konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $this->konselorLainUser = User::where('email', 'konselor.bagas@ruangaman.test')->firstOrFail();
        $this->pelaporUser = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $this->konselorAktif = Konselor::query()->where('user_id', $this->konselorUser->user_id)->firstOrFail();
        $this->konselorLain = Konselor::query()->where('user_id', $this->konselorLainUser->user_id)->firstOrFail();
        $this->statusProses = StatusKasus::query()->where('nama_status', 'Proses')->firstOrFail();
    }

    private function buatLaporanDanPenugasan(User $petugas, string $kode = 'RA-2026-SESI01'): LaporanKasus
    {
        $laporan = LaporanKasus::query()->create([
            'user_id' => $this->pelaporUser->user_id,
            'status_id' => $this->statusProses->status_id,
            'kode_laporan' => $kode,
            'judul' => 'Laporan Uji Sesi '.$kode,
            'kategori_kekerasan' => 'Psikis',
            'lokasi_kejadian' => 'Daring',
            'kronologi' => 'Kronologi uji untuk pencatatan sesi konseling.',
            'waktu_kejadian' => now()->subDays(3),
            'tingkat_urgensi' => 'sedang',
            'mode_anonim' => true,
        ]);

        PenangananKasus::query()->create([
            'laporan_id' => $laporan->laporan_id,
            'petugas_id' => $petugas->user_id,
            'tanggal_mulai' => now()->subDays(2)->toDateString(),
            'catatan' => 'Penugasan uji sesi konseling.',
        ]);

        return $laporan;
    }

    private function buatJadwal(
        Konselor $konselor,
        ?User $pelapor = null,
        string $status = 'dipesan',
        ?string $tanggal = null
    ): int {
        return (int) DB::table('jadwal_konseling')->insertGetId([
            'konselor_id' => $konselor->konselor_id,
            'user_id' => $pelapor?->user_id,
            'tanggal' => $tanggal ?? now()->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '10:00:00',
            'metode' => 'online',
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/sesi-uji',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    #[Test]
    public function guest_is_redirected_and_pelapor_is_forbidden(): void
    {
        $this->get(route('sesi-konseling.index'))->assertRedirect(route('login'));
        $this->get(route('sesi-konseling.create'))->assertRedirect(route('login'));

        $this->actingAs($this->pelaporUser)
            ->get(route('sesi-konseling.index'))
            ->assertForbidden();

        $this->actingAs($this->pelaporUser)
            ->get(route('sesi-konseling.create'))
            ->assertForbidden();
    }

    #[Test]
    public function konselor_penangan_can_crud_own_sesi_without_mutating_jadwal_status(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-SESI01');
        $jadwalSendiri = $this->buatJadwal($this->konselorAktif, $this->pelaporUser, 'dipesan', now()->toDateString());

        $res = $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $jadwalSendiri,
            'catatan' => 'Catatan sesi pertama bersama penyintas berjalan kondusif.',
            'hasil' => 'Rekomendasi tindak lanjut sesi kedua pekan depan.',
        ]);

        $sesi = SesiKonseling::query()->where('jadwal_id', $jadwalSendiri)->firstOrFail();
        $res->assertRedirect(route('sesi-konseling.show', $sesi));
        $res->assertSessionHas('success');

        // Status jadwal_konseling (milik PBI-14) TIDAK boleh diubah oleh modul sesi
        $this->assertSame('dipesan', DB::table('jadwal_konseling')->where('jadwal_id', $jadwalSendiri)->value('status'));

        // Show & Update
        $this->actingAs($this->konselorUser)
            ->get(route('sesi-konseling.show', $sesi))
            ->assertOk()
            ->assertSee('Catatan sesi pertama')
            ->assertDontSee($this->pelaporUser->email);

        $this->actingAs($this->konselorUser)->put(route('sesi-konseling.update', $sesi), [
            'catatan' => 'Catatan sesi diperbarui dengan detail observasi.',
            'hasil' => 'Rekomendasi diperbarui dengan rujukan psikologis.',
        ])->assertRedirect(route('sesi-konseling.show', $sesi));

        $this->assertSame('Catatan sesi diperbarui dengan detail observasi.', $sesi->refresh()->catatan);

        // Soft delete
        $this->actingAs($this->konselorUser)
            ->delete(route('sesi-konseling.destroy', $sesi))
            ->assertRedirect(route('sesi-konseling.index'));

        $this->assertSoftDeleted('sesi_konseling', ['sesi_id' => $sesi->sesi_id]);
        $this->actingAs($this->konselorUser)
            ->get(route('sesi-konseling.index'))
            ->assertDontSee('Catatan sesi diperbarui dengan detail observasi.');
    }

    #[Test]
    public function sesi_can_be_created_with_nullable_jadwal_and_filtered_by_laporan(): void
    {
        $laporanA = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-LAP001');
        $laporanB = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-LAP002');

        // Buat sesi tanpa jadwal_id (nullable)
        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporanA->laporan_id,
            'jadwal_id' => null,
            'catatan' => 'Catatan sesi darurat tanpa slot jadwal terlebih dahulu.',
            'hasil' => 'Rekomendasi pendampingan lanjutan untuk laporan A.',
        ])->assertRedirect();

        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporanB->laporan_id,
            'jadwal_id' => null,
            'catatan' => 'Catatan sesi untuk laporan B yang berbeda.',
            'hasil' => 'Rekomendasi tindak lanjut laporan B.',
        ])->assertRedirect();

        // Read "riwayat sesi per laporan"
        $filtered = $this->actingAs($this->konselorUser)
            ->get(route('sesi-konseling.index', ['laporan_id' => $laporanA->laporan_id]));

        $filtered->assertOk();
        $filtered->assertSee('Catatan sesi darurat tanpa slot jadwal');
        $filtered->assertDontSee('Catatan sesi untuk laporan B');
    }

    #[Test]
    public function non_assigned_konselor_cannot_create_or_access_sesi_for_other_laporan(): void
    {
        $laporanLain = $this->buatLaporanDanPenugasan($this->konselorLainUser, 'RA-2026-LAIN01');

        // Konselor yang tidak ditugaskan pada laporan tidak boleh mencatat sesi untuk laporan tersebut
        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporanLain->laporan_id,
            'catatan' => 'Percobaan mencatat sesi untuk laporan konselor lain.',
            'hasil' => 'Rekomendasi tidak sah.',
        ])->assertSessionHasErrors('laporan_id');

        $sesiLain = SesiKonseling::query()->create([
            'laporan_id' => $laporanLain->laporan_id,
            'konselor_id' => $this->konselorLain->konselor_id,
            'jadwal_id' => null,
            'catatan' => 'Catatan milik konselor penangan lain.',
            'hasil' => 'Hasil milik konselor penangan lain.',
        ]);

        $this->actingAs($this->konselorUser)->get(route('sesi-konseling.show', $sesiLain))->assertForbidden();
        $this->actingAs($this->konselorUser)->get(route('sesi-konseling.edit', $sesiLain))->assertForbidden();
        $this->actingAs($this->konselorUser)->delete(route('sesi-konseling.destroy', $sesiLain))->assertForbidden();
    }

    #[Test]
    public function unbooked_or_future_jadwal_cannot_be_selected_for_sesi(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-JAD01');

        // 1. Slot kosong berstatus 'tersedia' (belum dipesan) harus ditolak
        $slotKosong = $this->buatJadwal($this->konselorAktif, null, 'tersedia', now()->toDateString());
        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $slotKosong,
            'catatan' => 'Percobaan mencatat sesi pada slot yang belum dipesan.',
            'hasil' => 'Rekomendasi tidak boleh tersimpan.',
        ])->assertSessionHasErrors('jadwal_id');

        // 2. Jadwal masa depan (minggu depan) harus ditolak
        $slotMasaDepan = $this->buatJadwal($this->konselorAktif, $this->pelaporUser, 'dipesan', now()->addDays(7)->toDateString());
        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $slotMasaDepan,
            'catatan' => 'Percobaan mencatat sesi untuk jadwal minggu depan.',
            'hasil' => 'Rekomendasi tidak boleh tersimpan.',
        ])->assertSessionHasErrors('jadwal_id');

        $this->assertDatabaseCount('sesi_konseling', 0);
    }

    #[Test]
    public function admin_kasus_can_view_all_and_duplicate_jadwal_is_rejected(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorLainUser, 'RA-2026-ADM01');
        $jadwal = $this->buatJadwal($this->konselorLain, $this->pelaporUser, 'dipesan', now()->toDateString());

        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'konselor_id' => $this->konselorLain->konselor_id,
            'jadwal_id' => $jadwal,
            'catatan' => 'Catatan sesi oleh admin kasus untuk dokumentasi.',
            'hasil' => 'Rekomendasi pendampingan lanjutan.',
        ])->assertRedirect();

        // Duplikat jadwal_id ditolak
        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'konselor_id' => $this->konselorLain->konselor_id,
            'jadwal_id' => $jadwal,
            'catatan' => 'Percobaan duplikat sesi pada jadwal yang sama.',
            'hasil' => 'Rekomendasi duplikat.',
        ])->assertSessionHasErrors('jadwal_id');

        $this->assertDatabaseCount('sesi_konseling', 1);
    }

    #[Test]
    public function validation_requires_minimum_length_for_catatan_and_hasil(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-VAL01');

        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'konselor_id' => $this->konselorAktif->konselor_id,
            'catatan' => 'Pendek',
            'hasil' => 'Pendek',
        ])->assertSessionHasErrors(['catatan', 'hasil']);

        $this->assertDatabaseCount('sesi_konseling', 0);
    }

    #[Test]
    public function sesi_bisa_dicatat_untuk_jadwal_hari_ini_yang_tersimpan_dengan_jam(): void
    {
        // Regresi Dusk UAT-037: kolom tanggal di SQLite tersimpan "Y-m-d 00:00:00", dulu dibandingkan
        // sebagai teks dengan "Y-m-d" sehingga jadwal hari ini dianggap masih di masa depan.
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-HARIINI');
        $jadwal = $this->buatJadwal($this->konselorAktif, $this->pelaporUser, 'dipesan', now()->toDateString().' 00:00:00');

        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $jadwal,
            'catatan' => 'Sesi pada hari yang sama dengan jadwal.',
            'hasil' => 'Rekomendasi tindak lanjut.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sesi_konseling', ['jadwal_id' => $jadwal, 'laporan_id' => $laporan->laporan_id]);
    }

    #[Test]
    public function sesi_tetap_ditolak_untuk_jadwal_besok(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-BESOK');
        $jadwal = $this->buatJadwal($this->konselorAktif, $this->pelaporUser, 'dipesan', now()->addDay()->toDateString().' 00:00:00');

        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $jadwal,
            'catatan' => 'Belum waktunya.',
            'hasil' => 'Belum waktunya.',
        ])->assertSessionHasErrors('jadwal_id');

        $this->assertDatabaseMissing('sesi_konseling', ['jadwal_id' => $jadwal]);
    }

    #[Test]
    public function soft_deleted_sesi_allows_recording_new_sesi_for_same_jadwal(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-RE01');
        $jadwal = $this->buatJadwal($this->konselorAktif, $this->pelaporUser, 'dipesan', now()->toDateString());

        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $jadwal,
            'catatan' => 'Catatan sesi pertama sebelum dihapus.',
            'hasil' => 'Rekomendasi awal sebelum dihapus.',
        ])->assertRedirect();

        $sesiPertama = SesiKonseling::query()->where('jadwal_id', $jadwal)->firstOrFail();

        $this->actingAs($this->konselorUser)
            ->delete(route('sesi-konseling.destroy', $sesiPertama))
            ->assertRedirect(route('sesi-konseling.index'));

        $this->assertSoftDeleted('sesi_konseling', ['sesi_id' => $sesiPertama->sesi_id]);

        // Catat ulang sesi baru pada jadwal_id yang sama -> harus berhasil
        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'jadwal_id' => $jadwal,
            'catatan' => 'Catatan sesi pengganti setelah sesi pertama dihapus.',
            'hasil' => 'Rekomendasi sesi pengganti yang sah.',
        ])->assertRedirect();

        $this->assertSame(1, SesiKonseling::query()->where('jadwal_id', $jadwal)->count());
    }

    #[Test]
    public function admin_kasus_cannot_pair_jadwal_with_mismatched_konselor(): void
    {
        $laporan = $this->buatLaporanDanPenugasan($this->konselorUser, 'RA-2026-MIS01');
        $jadwalKonselorLain = $this->buatJadwal($this->konselorLain, $this->pelaporUser, 'dipesan', now()->toDateString());

        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'laporan_id' => $laporan->laporan_id,
            'konselor_id' => $this->konselorAktif->konselor_id,
            'jadwal_id' => $jadwalKonselorLain,
            'catatan' => 'Percobaan memasangkan jadwal konselor lain ke konselor aktif.',
            'hasil' => 'Rekomendasi tidak boleh tersimpan.',
        ])->assertSessionHasErrors('jadwal_id');

        $this->assertDatabaseCount('sesi_konseling', 0);
    }
}
