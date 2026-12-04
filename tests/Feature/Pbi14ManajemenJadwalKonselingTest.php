<?php

namespace Tests\Feature;

use App\Models\JadwalKonseling;
use App\Models\Konselor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Pbi14ManajemenJadwalKonselingTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private User $konselorUser;

    private User $konselorLainUser;

    private User $pelaporUser;

    private User $pelaporLainUser;

    private Konselor $konselorAktif;

    private Konselor $konselorLain;

    private Konselor $konselorCuti;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->adminUser = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $this->konselorUser = User::where('email', 'konselor@ruangaman.test')->firstOrFail();
        $this->pelaporUser = User::where('email', 'pelapor@ruangaman.test')->firstOrFail();

        $this->konselorAktif = Konselor::query()
            ->where('user_id', $this->konselorUser->user_id)
            ->firstOrFail();

        $this->konselorCuti = Konselor::query()
            ->where('status', Konselor::STATUS_CUTI)
            ->firstOrFail();

        $this->konselorLainUser = User::where('email', 'konselor.bagas@ruangaman.test')->firstOrFail();
        $this->konselorLain = Konselor::query()
            ->where('user_id', $this->konselorLainUser->user_id)
            ->firstOrFail();

        $rolePelapor = Role::where('nama_role', 'Pelapor')->firstOrFail();
        $this->pelaporLainUser = User::query()->create([
            'role_id' => $rolePelapor->role_id,
            'nama_tampilan' => 'Teratai Putih',
            'email' => 'pelapor.lain@ruangaman.test',
            'password_hash' => 'password',
            'status' => 'aktif',
        ]);
    }

    private function buatSlot(array $override = []): JadwalKonseling
    {
        return JadwalKonseling::query()->create(array_merge([
            'konselor_id' => $this->konselorAktif->konselor_id,
            'user_id' => null,
            'tanggal' => now()->addDays(3)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '10:00:00',
            'metode' => JadwalKonseling::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/slot-uji',
            'status' => JadwalKonseling::STATUS_TERSEDIA,
        ], $override));
    }

    #[Test]
    public function guest_is_redirected_to_login_for_all_jadwal_routes(): void
    {
        $slot = $this->buatSlot();

        $this->get(route('admin.jadwal-konseling.index'))->assertRedirect(route('login'));
        $this->get(route('konselor.jadwal.index'))->assertRedirect(route('login'));
        $this->get(route('konseling.index'))->assertRedirect(route('login'));
        $this->get(route('konseling.jadwal-saya'))->assertRedirect(route('login'));
        $this->post(route('konseling.pesan', $slot))->assertRedirect(route('login'));
    }

    #[Test]
    public function rbac_enforces_strict_role_boundaries_with_403(): void
    {
        $slot = $this->buatSlot();

        // Pelapor & Konselor tidak bisa masuk halaman Admin
        $this->actingAs($this->pelaporUser)
            ->get(route('admin.jadwal-konseling.index'))
            ->assertForbidden();

        $this->actingAs($this->konselorUser)
            ->get(route('admin.jadwal-konseling.index'))
            ->assertForbidden();

        // Admin & Pelapor tidak bisa masuk halaman mandiri Konselor
        $this->actingAs($this->adminUser)
            ->get(route('konselor.jadwal.index'))
            ->assertForbidden();

        $this->actingAs($this->pelaporUser)
            ->get(route('konselor.jadwal.index'))
            ->assertForbidden();

        // Admin & Konselor tidak bisa mengakses halaman pemesanan Pelapor
        $this->actingAs($this->adminUser)
            ->get(route('konseling.index'))
            ->assertForbidden();

        $this->actingAs($this->konselorUser)
            ->post(route('konseling.pesan', $slot))
            ->assertForbidden();
    }

    #[Test]
    public function admin_kasus_can_create_view_update_and_delete_available_slot(): void
    {
        $tanggal = now()->addDays(4)->toDateString();

        $createRes = $this->actingAs($this->adminUser)->post(route('admin.jadwal-konseling.store'), [
            'konselor_id' => $this->konselorAktif->konselor_id,
            'tanggal' => $tanggal,
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:00',
            'metode' => JadwalKonseling::METODE_OFFLINE,
            'lokasi_atau_tautan' => 'Ruang Konseling Mawar',
        ]);

        $jadwal = JadwalKonseling::query()->latest('jadwal_id')->firstOrFail();
        $createRes->assertRedirect(route('admin.jadwal-konseling.show', $jadwal));
        $createRes->assertSessionHas('success');

        $this->assertDatabaseHas('jadwal_konseling', [
            'jadwal_id' => $jadwal->jadwal_id,
            'konselor_id' => $this->konselorAktif->konselor_id,
            'metode' => 'offline',
            'status' => 'tersedia',
        ]);

        // Detail & Edit
        $this->actingAs($this->adminUser)
            ->get(route('admin.jadwal-konseling.show', $jadwal))
            ->assertOk()
            ->assertSee('Ruang Konseling Mawar');

        $updateRes = $this->actingAs($this->adminUser)->put(route('admin.jadwal-konseling.update', $jadwal), [
            'konselor_id' => $this->konselorAktif->konselor_id,
            'tanggal' => $tanggal,
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:30',
            'metode' => JadwalKonseling::METODE_ONLINE,
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/baru',
            'status' => JadwalKonseling::STATUS_TERSEDIA,
        ]);

        $updateRes->assertRedirect(route('admin.jadwal-konseling.show', $jadwal));
        $this->assertSame('online', $jadwal->refresh()->metode);
        $this->assertSame('11:30:00', $jadwal->waktu_selesai);

        // Hapus slot tersedia
        $deleteRes = $this->actingAs($this->adminUser)
            ->delete(route('admin.jadwal-konseling.destroy', $jadwal));

        $deleteRes->assertRedirect(route('admin.jadwal-konseling.index'));
        $this->assertDatabaseMissing('jadwal_konseling', ['jadwal_id' => $jadwal->jadwal_id]);
    }

    #[Test]
    public function duplicate_slot_and_invalid_time_range_are_rejected(): void
    {
        $tanggal = now()->addDays(5)->toDateString();
        $this->buatSlot([
            'konselor_id' => $this->konselorAktif->konselor_id,
            'tanggal' => $tanggal,
            'waktu_mulai' => '14:00:00',
            'waktu_selesai' => '15:00:00',
        ]);

        // Duplikat konselor_id + tanggal + waktu_mulai
        $this->actingAs($this->adminUser)
            ->post(route('admin.jadwal-konseling.store'), [
                'konselor_id' => $this->konselorAktif->konselor_id,
                'tanggal' => $tanggal,
                'waktu_mulai' => '14:00',
                'waktu_selesai' => '15:00',
                'metode' => 'online',
            ])
            ->assertSessionHasErrors('waktu_mulai');

        // Waktu selesai <= waktu mulai
        $this->actingAs($this->adminUser)
            ->post(route('admin.jadwal-konseling.store'), [
                'konselor_id' => $this->konselorAktif->konselor_id,
                'tanggal' => $tanggal,
                'waktu_mulai' => '16:00',
                'waktu_selesai' => '15:30',
                'metode' => 'online',
            ])
            ->assertSessionHasErrors('waktu_selesai');

        $this->assertDatabaseCount('jadwal_konseling', 1);
    }

    #[Test]
    public function slot_cannot_be_created_for_cuti_or_nonaktif_counselor(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('admin.jadwal-konseling.store'), [
                'konselor_id' => $this->konselorCuti->konselor_id,
                'tanggal' => now()->addDays(3)->toDateString(),
                'waktu_mulai' => '09:00',
                'waktu_selesai' => '10:00',
                'metode' => 'online',
            ])
            ->assertSessionHasErrors('konselor_id');

        $this->assertDatabaseCount('jadwal_konseling', 0);
    }

    #[Test]
    public function konselor_can_manage_own_slots_and_cannot_access_other_counselor_slots(): void
    {
        $tanggal = now()->addDays(4)->toDateString();

        // Konselor membuat slot untuk dirinya sendiri
        $res = $this->actingAs($this->konselorUser)->post(route('konselor.jadwal.store'), [
            'tanggal' => $tanggal,
            'waktu_mulai' => '11:00',
            'waktu_selesai' => '12:00',
            'metode' => 'online',
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/konselor-1',
        ]);

        $ownSlot = JadwalKonseling::query()->where('konselor_id', $this->konselorAktif->konselor_id)->firstOrFail();
        $res->assertRedirect(route('konselor.jadwal.show', $ownSlot));

        // Slot milik konselor lain tidak boleh dilihat, diubah, atau dihapus
        $otherSlot = $this->buatSlot([
            'konselor_id' => $this->konselorLain->konselor_id,
            'tanggal' => now()->addDays(6)->toDateString(),
        ]);

        $this->actingAs($this->konselorUser)
            ->get(route('konselor.jadwal.show', $otherSlot))
            ->assertForbidden();

        $this->actingAs($this->konselorUser)
            ->get(route('konselor.jadwal.edit', $otherSlot))
            ->assertForbidden();

        $this->actingAs($this->konselorUser)
            ->put(route('konselor.jadwal.update', $otherSlot), [
                'tanggal' => now()->addDays(6)->toDateString(),
                'waktu_mulai' => '09:00',
                'waktu_selesai' => '10:00',
                'metode' => 'offline',
            ])
            ->assertForbidden();

        $this->actingAs($this->konselorUser)
            ->delete(route('konselor.jadwal.destroy', $otherSlot))
            ->assertForbidden();

        $this->assertDatabaseHas('jadwal_konseling', ['jadwal_id' => $otherSlot->jadwal_id]);
    }

    #[Test]
    public function pelapor_can_browse_and_filter_available_slots_without_seeing_emails(): void
    {
        $slotOnline = $this->buatSlot([
            'konselor_id' => $this->konselorAktif->konselor_id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '10:00:00',
            'metode' => JadwalKonseling::METODE_ONLINE,
        ]);

        $slotOffline = $this->buatSlot([
            'konselor_id' => $this->konselorLain->konselor_id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '14:00:00',
            'metode' => JadwalKonseling::METODE_OFFLINE,
        ]);

        $res = $this->actingAs($this->pelaporUser)->get(route('konseling.index'));
        $res->assertOk();
        $res->assertSee($this->konselorAktif->nama);
        $res->assertSee($this->konselorLain->nama);
        $res->assertDontSee($this->konselorUser->email);
        $res->assertDontSee($this->konselorLainUser->email);

        // Filter metode offline
        $filtered = $this->actingAs($this->pelaporUser)
            ->get(route('konseling.index', ['metode' => 'offline']));
        $filtered->assertOk();
        $filtered->assertSee($slotOffline->rentangWaktuLabel());
        $filtered->assertDontSee($slotOnline->rentangWaktuLabel());
    }

    #[Test]
    public function katalog_slot_tidak_membocorkan_lokasi_atau_data_mentah_jadwal(): void
    {
        $this->buatSlot([
            'konselor_id' => $this->konselorAktif->konselor_id,
            'tanggal' => now()->addDays(2)->toDateString(),
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/rahasia-sebelum-pesan',
        ]);

        $res = $this->actingAs($this->pelaporUser)->get(route('konseling.index'));
        $res->assertOk();
        $res->assertDontSee('rahasia-sebelum-pesan');
        $res->assertDontSee('"jadwal_id":', false);
    }

    #[Test]
    public function pelapor_can_book_available_slot_and_second_pelapor_cannot_double_book(): void
    {
        $slot = $this->buatSlot([
            'lokasi_atau_tautan' => 'https://meet.ruangaman.test/privat-link',
        ]);

        $bookRes = $this->actingAs($this->pelaporUser)->post(route('konseling.pesan', $slot));
        $bookRes->assertRedirect(route('konseling.jadwal-saya'));
        $bookRes->assertSessionHas('success');

        $slot->refresh();
        $this->assertSame(JadwalKonseling::STATUS_DIPESAN, $slot->status);
        $this->assertSame((int) $this->pelaporUser->user_id, (int) $slot->user_id);

        // Pelapor lain mencoba memesan slot yang sama -> ditolak
        $secondRes = $this->actingAs($this->pelaporLainUser)->post(route('konseling.pesan', $slot));
        $secondRes->assertRedirect(route('konseling.index'));
        $secondRes->assertSessionHas('error');
        $this->assertSame((int) $this->pelaporUser->user_id, (int) $slot->refresh()->user_id);

        // Halaman Jadwal Saya menampilkan tautan pertemuan untuk pemesan
        $this->actingAs($this->pelaporUser)
            ->get(route('konseling.jadwal-saya'))
            ->assertOk()
            ->assertSee('https://meet.ruangaman.test/privat-link');
    }

    #[Test]
    public function pelapor_cannot_book_past_slot_or_overlapping_time_slot(): void
    {
        $pastSlot = $this->buatSlot([
            'tanggal' => now()->subDays(1)->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '10:00:00',
        ]);

        $this->actingAs($this->pelaporUser)
            ->post(route('konseling.pesan', $pastSlot))
            ->assertRedirect(route('konseling.index'))
            ->assertSessionHas('error');

        $this->assertNull($pastSlot->refresh()->user_id);

        // Bentrok waktu pada tanggal yang sama dengan konselor berbeda
        $tanggal = now()->addDays(5)->toDateString();
        $slotA = $this->buatSlot([
            'konselor_id' => $this->konselorAktif->konselor_id,
            'tanggal' => $tanggal,
            'waktu_mulai' => '10:00:00',
            'waktu_selesai' => '11:00:00',
        ]);
        $slotB = $this->buatSlot([
            'konselor_id' => $this->konselorLain->konselor_id,
            'tanggal' => $tanggal,
            'waktu_mulai' => '10:30:00',
            'waktu_selesai' => '11:30:00',
        ]);

        $this->actingAs($this->pelaporUser)->post(route('konseling.pesan', $slotA))
            ->assertRedirect(route('konseling.jadwal-saya'));

        $this->actingAs($this->pelaporUser)->post(route('konseling.pesan', $slotB))
            ->assertRedirect(route('konseling.index'))
            ->assertSessionHas('error');

        $this->assertSame(JadwalKonseling::STATUS_TERSEDIA, $slotB->refresh()->status);
    }

    #[Test]
    public function pelapor_can_cancel_own_booking_returning_slot_to_tersedia(): void
    {
        $slot = $this->buatSlot([
            'user_id' => $this->pelaporUser->user_id,
            'status' => JadwalKonseling::STATUS_DIPESAN,
        ]);

        // Pelapor lain tidak boleh membatalkan jadwal milik pelapor pertama
        $this->actingAs($this->pelaporLainUser)
            ->patch(route('konseling.batalkan', $slot))
            ->assertForbidden();

        // Pemilik pemesanan membatalkan -> kembali tersedia & user_id null
        $res = $this->actingAs($this->pelaporUser)
            ->patch(route('konseling.batalkan', $slot));

        $res->assertRedirect();
        $res->assertSessionHas('success');

        $slot->refresh();
        $this->assertSame(JadwalKonseling::STATUS_TERSEDIA, $slot->status);
        $this->assertNull($slot->user_id);
    }

    #[Test]
    public function booked_or_sesi_slot_cannot_be_deleted_permanently_and_can_be_completed_or_cancelled(): void
    {
        $bookedSlot = $this->buatSlot([
            'user_id' => $this->pelaporUser->user_id,
            'status' => JadwalKonseling::STATUS_DIPESAN,
        ]);

        // Hapus permanen slot yang sedang dipesan harus ditolak
        $this->actingAs($this->adminUser)
            ->delete(route('admin.jadwal-konseling.destroy', $bookedSlot))
            ->assertRedirect(route('admin.jadwal-konseling.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('jadwal_konseling', ['jadwal_id' => $bookedSlot->jadwal_id]);

        // Tandai selesai oleh konselor pemilik
        $this->actingAs($this->konselorUser)
            ->patch(route('konselor.jadwal.selesai', $bookedSlot))
            ->assertRedirect(route('konselor.jadwal.show', $bookedSlot))
            ->assertSessionHas('success');

        $this->assertSame(JadwalKonseling::STATUS_SELESAI, $bookedSlot->refresh()->status);

        // Slot tersedia dengan catatan sesi konseling tidak boleh dihapus
        $slotDenganSesi = $this->buatSlot([
            'tanggal' => now()->addDays(7)->toDateString(),
            'status' => JadwalKonseling::STATUS_DIBATALKAN,
        ]);

        DB::table('sesi_konseling')->insert([
            'jadwal_id' => $slotDenganSesi->jadwal_id,
            'catatan' => 'Catatan uji integritas.',
            'hasil' => 'Rekomendasi tindak lanjut.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->adminUser)
            ->delete(route('admin.jadwal-konseling.destroy', $slotDenganSesi))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('jadwal_konseling', ['jadwal_id' => $slotDenganSesi->jadwal_id]);
    }

    #[Test]
    public function admin_and_konselor_views_never_expose_pelapor_email(): void
    {
        $slot = $this->buatSlot([
            'user_id' => $this->pelaporUser->user_id,
            'status' => JadwalKonseling::STATUS_DIPESAN,
        ]);

        $this->actingAs($this->adminUser)
            ->get(route('admin.jadwal-konseling.show', $slot))
            ->assertOk()
            ->assertDontSee($this->pelaporUser->email);

        $this->actingAs($this->konselorUser)
            ->get(route('konselor.jadwal.show', $slot))
            ->assertOk()
            ->assertDontSee($this->pelaporUser->email);
    }
}
