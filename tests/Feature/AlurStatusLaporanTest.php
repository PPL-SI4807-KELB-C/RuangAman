<?php

namespace Tests\Feature;

use App\Models\LaporanKasus;
use App\Models\PenangananKasus;
use App\Models\StatusKasus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-15: status laporan berubah lewat keputusan Admin, tercatat di log, dan diberitahukan.
 */
class AlurStatusLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $konselor;

    private User $pelapor;

    private LaporanKasus $laporan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        [$this->admin, $this->konselor, $this->pelapor] = array_map(
            fn (string $nama) => User::query()->where('email', "{$nama}@ruangaman.test")->firstOrFail(),
            ['admin', 'konselor', 'pelapor'],
        );
        $this->laporan = LaporanKasus::query()->create([
            'user_id' => $this->pelapor->user_id,
            'status_id' => StatusKasus::query()->where('nama_status', 'Pending')->value('status_id'),
            'kode_laporan' => 'RA-2026-ALUR01',
            'judul' => 'Laporan uji alur status',
            'kategori_kekerasan' => 'Siber',
            'lokasi_kejadian' => 'Bandung',
            'kronologi' => 'Kronologi rahasia untuk uji alur.',
            'waktu_kejadian' => now()->subDay(),
            'tingkat_urgensi' => 'sedang',
            'mode_anonim' => true,
        ]);
    }

    private function putuskan(array $data, ?User $pelaku = null)
    {
        return $this->actingAs($pelaku ?? $this->admin)
            ->from(route('admin.laporan.show', $this->laporan))
            ->patch(route('admin.laporan.status', $this->laporan), $data);
    }

    private function assertStatus(string $nama): void
    {
        $this->assertSame($nama, $this->laporan->fresh()->statusKasus->nama_status);
    }

    public function test_alur_penuh_dari_pending_sampai_selesai(): void
    {
        $this->putuskan(['aksi' => 'setujui', 'petugas_id' => $this->konselor->user_id])->assertSessionHas('success');
        $this->assertStatus('Proses');
        $penanganan = PenangananKasus::query()->where('laporan_id', $this->laporan->laporan_id)->firstOrFail();
        $this->assertSame($this->konselor->user_id, $penanganan->petugas_id);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->pelapor->user_id, 'tipe' => 'status_kasus']);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->konselor->user_id, 'judul' => 'Kasus baru ditugaskan']);

        $this->putuskan(['aksi' => 'tindak_lanjut', 'catatan' => 'Lengkapi catatan sesi.'])->assertSessionHas('success');
        $this->assertStatus('Proses');

        $this->putuskan(['aksi' => 'selesai'])->assertSessionHas('success');
        $this->assertStatus('Selesai');
        $this->assertNotNull($penanganan->fresh()->tanggal_selesai);
        $this->assertDatabaseCount('log_penanganan', 3);

        // Kronologi tidak boleh ikut di notifikasi.
        $this->assertDatabaseMissing('notifikasi', ['pesan' => $this->laporan->kronologi]);
    }

    public function test_tolak_wajib_alasan_dan_pelapor_diberi_tahu(): void
    {
        $this->putuskan(['aksi' => 'tolak'])->assertSessionHasErrors('catatan');
        $this->assertStatus('Pending');

        $this->putuskan(['aksi' => 'tolak', 'catatan' => 'Data tidak lengkap.'])->assertSessionHas('success');
        $this->assertStatus('Ditolak');
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->pelapor->user_id,
            'pesan' => 'Laporan RA-2026-ALUR01 belum dapat diproses. Alasan: Data tidak lengkap.',
        ]);
    }

    public function test_setujui_wajib_petugas_aktif_yang_berhak(): void
    {
        $this->putuskan(['aksi' => 'setujui'])->assertSessionHasErrors('petugas_id');
        $this->putuskan(['aksi' => 'setujui', 'petugas_id' => $this->pelapor->user_id])->assertSessionHasErrors('petugas_id');
        $this->assertStatus('Pending');
    }

    public function test_transisi_tidak_sah_ditolak(): void
    {
        $this->putuskan(['aksi' => 'selesai'])->assertSessionHas('error');
        $this->assertStatus('Pending');

        $this->putuskan(['aksi' => 'tolak', 'catatan' => 'Tidak valid.']);
        $this->putuskan(['aksi' => 'setujui', 'petugas_id' => $this->konselor->user_id])->assertSessionHas('error');
        $this->assertStatus('Ditolak');
    }

    public function test_menugaskan_konselor_mengubah_status_menjadi_proses(): void
    {
        $data = ['laporan_id' => $this->laporan->laporan_id, 'petugas_id' => $this->konselor->user_id, 'tanggal_mulai' => now()->toDateString(), 'catatan' => 'Prioritaskan.'];
        $this->actingAs($this->admin)->post(route('admin.penanganan-kasus.store'), $data)->assertSessionHas('success');

        $this->assertStatus('Proses');
        $this->assertDatabaseCount('penanganan_kasus', 1 + PenangananKasus::query()->where('laporan_id', '!=', $this->laporan->laporan_id)->count());
        $this->assertDatabaseHas('log_penanganan', ['laporan_id' => $this->laporan->laporan_id, 'jenis_log' => 'otomatis_status']);
    }

    public function test_laporan_ditolak_tidak_dapat_ditugaskan(): void
    {
        $this->putuskan(['aksi' => 'tolak', 'catatan' => 'Tidak valid.']);

        $this->post(route('admin.penanganan-kasus.store'), ['laporan_id' => $this->laporan->laporan_id, 'petugas_id' => $this->konselor->user_id, 'tanggal_mulai' => now()->toDateString()])
            ->assertSessionHasErrors('laporan_id');
        $this->assertDatabaseMissing('penanganan_kasus', ['laporan_id' => $this->laporan->laporan_id]);
    }

    public function test_penugasan_lama_yang_masih_pending_dapat_diproses(): void
    {
        $penanganan = PenangananKasus::query()->create(['laporan_id' => $this->laporan->laporan_id, 'petugas_id' => $this->konselor->user_id, 'tanggal_mulai' => now()]);

        $this->actingAs($this->admin)->get(route('admin.penanganan-kasus.show', $penanganan))->assertOk()->assertSee('Setujui laporan');
        $this->putuskan(['aksi' => 'setujui'])->assertSessionHas('success');
        $this->assertStatus('Proses');
    }

    public function test_halaman_tinjau_dan_tombol_sesuai_status(): void
    {
        $this->actingAs($this->admin)->get(route('admin.penanganan-kasus.index'))->assertOk()->assertSee('Menunggu verifikasi')->assertSee('RA-2026-ALUR01');
        $this->get(route('admin.laporan.show', $this->laporan))->assertOk()->assertSee('Setujui laporan')->assertSee('Tolak laporan')->assertDontSee($this->pelapor->email);

        $this->putuskan(['aksi' => 'setujui', 'petugas_id' => $this->konselor->user_id]);
        $this->get(route('admin.laporan.show', $this->laporan))->assertSee('Setujui penyelesaian')->assertDontSee('Tolak laporan');

        $this->putuskan(['aksi' => 'selesai']);
        $this->get(route('admin.laporan.show', $this->laporan))->assertOk()->assertDontSee('Keputusan Admin');
    }

    public function test_peran_lain_ditolak(): void
    {
        foreach ([$this->pelapor, $this->konselor] as $pengguna) {
            $this->actingAs($pengguna)->get(route('admin.laporan.show', $this->laporan))->assertForbidden();
            $this->putuskan(['aksi' => 'tolak', 'catatan' => 'x'], $pengguna)->assertForbidden();
        }
        $this->assertStatus('Pending');
    }
}
