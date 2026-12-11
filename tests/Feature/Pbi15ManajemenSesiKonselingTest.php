<?php

namespace Tests\Feature;

use App\Models\Konselor;
use App\Models\SesiKonseling;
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
    }

    private function buatJadwal(Konselor $konselor, ?User $pelapor = null, string $status = 'dipesan'): int
    {
        return (int) DB::table('jadwal_konseling')->insertGetId([
            'konselor_id' => $konselor->konselor_id,
            'user_id' => $pelapor?->user_id,
            'tanggal' => now()->addDays(2)->toDateString(),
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
    public function konselor_can_crud_own_sesi_and_cannot_access_other_counselor_sesi(): void
    {
        $jadwalSendiri = $this->buatJadwal($this->konselorAktif, $this->pelaporUser);
        $jadwalLain = $this->buatJadwal($this->konselorLain, $this->pelaporUser);

        // Create
        $res = $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'jadwal_id' => $jadwalSendiri,
            'catatan' => 'Catatan sesi pertama bersama penyintas berjalan kondusif.',
            'hasil' => 'Rekomendasi tindak lanjut sesi kedua pekan depan.',
        ]);

        $sesi = SesiKonseling::query()->where('jadwal_id', $jadwalSendiri)->firstOrFail();
        $res->assertRedirect(route('sesi-konseling.show', $sesi));
        $res->assertSessionHas('success');

        // Status jadwal otomatis diperbarui ke selesai
        $this->assertSame('selesai', DB::table('jadwal_konseling')->where('jadwal_id', $jadwalSendiri)->value('status'));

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

        // Konselor tidak boleh mencatat sesi untuk jadwal milik konselor lain
        $this->actingAs($this->konselorUser)->post(route('sesi-konseling.store'), [
            'jadwal_id' => $jadwalLain,
            'catatan' => 'Percobaan mencatat sesi jadwal konselor lain.',
            'hasil' => 'Rekomendasi tidak sah.',
        ])->assertSessionHasErrors('jadwal_id');

        $sesiLain = SesiKonseling::query()->create([
            'jadwal_id' => $jadwalLain,
            'catatan' => 'Catatan milik konselor lain.',
            'hasil' => 'Hasil milik konselor lain.',
        ]);

        $this->actingAs($this->konselorUser)->get(route('sesi-konseling.show', $sesiLain))->assertForbidden();
        $this->actingAs($this->konselorUser)->get(route('sesi-konseling.edit', $sesiLain))->assertForbidden();
        $this->actingAs($this->konselorUser)->delete(route('sesi-konseling.destroy', $sesiLain))->assertForbidden();

        // Delete own
        $this->actingAs($this->konselorUser)
            ->delete(route('sesi-konseling.destroy', $sesi))
            ->assertRedirect(route('sesi-konseling.index'));

        $this->assertDatabaseMissing('sesi_konseling', ['sesi_id' => $sesi->sesi_id]);
    }

    #[Test]
    public function admin_kasus_can_view_all_and_duplicate_jadwal_is_rejected(): void
    {
        $jadwal = $this->buatJadwal($this->konselorLain, $this->pelaporUser);

        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'jadwal_id' => $jadwal,
            'catatan' => 'Catatan sesi oleh admin kasus untuk dokumentasi.',
            'hasil' => 'Rekomendasi pendampingan lanjutan.',
        ])->assertRedirect();

        // Duplikat jadwal_id ditolak
        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'jadwal_id' => $jadwal,
            'catatan' => 'Percobaan duplikat sesi pada jadwal yang sama.',
            'hasil' => 'Rekomendasi duplikat.',
        ])->assertSessionHasErrors('jadwal_id');

        $this->assertDatabaseCount('sesi_konseling', 1);
    }

    #[Test]
    public function validation_requires_minimum_length_for_catatan_and_hasil(): void
    {
        $jadwal = $this->buatJadwal($this->konselorAktif, $this->pelaporUser);

        $this->actingAs($this->adminUser)->post(route('sesi-konseling.store'), [
            'jadwal_id' => $jadwal,
            'catatan' => 'Pendek',
            'hasil' => 'Pendek',
        ])->assertSessionHasErrors(['catatan', 'hasil']);

        $this->assertDatabaseCount('sesi_konseling', 0);
    }
}
