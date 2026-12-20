<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * FR-04: filter periode grafik aktivitas konseling di dashboard Admin.
 * Data keempat periode dimuat sekaligus; tombol filter mengganti grafik di browser
 * tanpa reload/URL baru. ?periode= hanya menentukan periode awal.
 */
class DashboardFilterPeriodeKonselingTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $this->adminUser = User::where('email', 'admin@ruangaman.test')->firstOrFail();

        // Kamis, 17 Desember 2026 — minggu berjalan mulai Senin 14 Desember.
        Carbon::setTestNow(Carbon::parse('2026-12-17 10:00:00'));

        DB::table('sesi_konseling')->delete();

        foreach (['2026-12-17', '2026-12-15', '2026-12-03', '2026-06-10', '2023-05-01', '2021-12-31'] as $i => $tanggal) {
            $this->buatSesi($tanggal, $i);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatSesi(string $tanggal, int $urutan): void
    {
        $jadwalId = DB::table('jadwal_konseling')->insertGetId([
            'konselor_id' => DB::table('konselor')->value('konselor_id'),
            'tanggal' => $tanggal,
            'waktu_mulai' => sprintf('23:%02d:00', $urutan),
            'waktu_selesai' => sprintf('23:%02d:30', $urutan),
            'metode' => 'online',
            'status' => 'selesai',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'jadwal_id');

        DB::table('sesi_konseling')->insert([
            'jadwal_id' => $jadwalId,
            'catatan' => 'Catatan uji',
            'hasil' => 'Hasil uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function dashboard(string $query = ''): TestResponse
    {
        return $this->actingAs($this->adminUser)->get(route('dashboard').$query)->assertOk();
    }

    /** Data satu periode dari objek yang dikirim ke komponen Alpine. */
    private function periode(string $kunci, string $query = ''): array
    {
        return $this->dashboard($query)->viewData('dataKonselingPerPeriode')[$kunci];
    }

    private function label(string $tanggal, string $format): string
    {
        return Carbon::parse($tanggal)->translatedFormat($format);
    }

    public function test_halaman_memuat_data_keempat_periode_sekaligus(): void
    {
        $data = $this->dashboard()->viewData('dataKonselingPerPeriode');

        $this->assertSame(['harian', 'mingguan', 'bulanan', 'tahunan'], array_keys($data));

        foreach ($data as $periode) {
            $this->assertSame(
                ['labels', 'data', 'judul', 'ringkasan', 'ariaLabel'],
                array_keys($periode),
            );
            $this->assertCount(count($periode['labels']), $periode['data']);
        }
    }

    public function test_harian_empat_belas_hari_terakhir(): void
    {
        $harian = $this->periode('harian');

        $this->assertCount(14, $harian['labels']);
        $this->assertSame($this->label('2026-12-04', 'd M'), $harian['labels'][0]);
        $this->assertSame($this->label('2026-12-17', 'd M'), $harian['labels'][13]);
        $this->assertSame(1, $harian['data'][13]); // 17 Des
        $this->assertSame(1, $harian['data'][11]); // 15 Des
        $this->assertSame(2, array_sum($harian['data']));
        $this->assertSame('Aktivitas konseling per hari', $harian['judul']);
        $this->assertSame('2 sesi 14 hari terakhir', $harian['ringkasan']);
        $this->assertSame('Grafik batang aktivitas konseling per hari, empat belas hari terakhir', $harian['ariaLabel']);
    }

    public function test_mingguan_dua_belas_minggu_mulai_senin(): void
    {
        $mingguan = $this->periode('mingguan');

        $this->assertCount(12, $mingguan['labels']);
        $this->assertSame($this->label('2026-09-28', 'd M'), $mingguan['labels'][0]);
        $this->assertSame($this->label('2026-12-14', 'd M'), $mingguan['labels'][11]);
        $this->assertSame(2, $mingguan['data'][11]); // 15 & 17 Des
        $this->assertSame(0, $mingguan['data'][10]); // minggu 7 Des
        $this->assertSame(1, $mingguan['data'][9]);  // minggu 30 Nov (3 Des)
        $this->assertSame(3, array_sum($mingguan['data']));
        $this->assertSame('3 sesi 12 minggu terakhir', $mingguan['ringkasan']);
    }

    public function test_bulanan_enam_bulan_terakhir(): void
    {
        $bulanan = $this->periode('bulanan');

        $this->assertCount(6, $bulanan['labels']);
        $this->assertSame($this->label('2026-07-01', 'M Y'), $bulanan['labels'][0]);
        $this->assertSame($this->label('2026-12-01', 'M Y'), $bulanan['labels'][5]);
        $this->assertSame([0, 0, 0, 0, 0, 3], $bulanan['data']);
        $this->assertSame('3 sesi 6 bulan terakhir', $bulanan['ringkasan']);
    }

    public function test_tahunan_lima_tahun_terakhir(): void
    {
        $tahunan = $this->periode('tahunan');

        $this->assertSame(['2022', '2023', '2024', '2025', '2026'], $tahunan['labels']);
        $this->assertSame([0, 1, 0, 0, 4], $tahunan['data']);
        $this->assertSame('5 sesi 5 tahun terakhir', $tahunan['ringkasan']);
    }

    public function test_data_periode_tidak_bergantung_pada_query_string(): void
    {
        $this->assertSame(
            $this->dashboard()->viewData('dataKonselingPerPeriode'),
            $this->dashboard('?periode=tahunan')->viewData('dataKonselingPerPeriode'),
        );
    }

    public function test_periode_awal_dari_query_string(): void
    {
        foreach (['harian', 'mingguan', 'bulanan', 'tahunan'] as $kunci) {
            $response = $this->dashboard('?periode='.$kunci);
            $data = $response->viewData('dataKonselingPerPeriode')[$kunci];

            $this->assertSame($kunci, $response->viewData('periodeKonseling'));
            $this->assertSame($data['labels'], $response->viewData('grafikKonseling')['data']['labels']);
            $this->assertSame($data['data'], $response->viewData('grafikKonseling')['data']['datasets'][0]['data']);
            $response->assertSee($data['judul']);
            $response->assertSee($data['ringkasan']);
        }
    }

    public function test_tanpa_atau_periode_tidak_valid_jatuh_ke_bulanan(): void
    {
        foreach (['', '?periode=abad', '?periode[]=harian', '?periode='] as $query) {
            $response = $this->dashboard($query);

            $this->assertSame('bulanan', $response->viewData('periodeKonseling'));
            $this->assertCount(6, $response->viewData('grafikKonseling')['data']['labels']);
        }
    }

    public function test_tombol_filter_tanpa_tautan_dan_satu_yang_aktif(): void
    {
        $response = $this->dashboard('?periode=mingguan');
        $html = $response->getContent();

        $response->assertSee('Periode grafik aktivitas konseling');
        $response->assertSee('x-data="grafikPeriode(', false);
        $response->assertSee('x-on:click="pilih(', false);
        $this->assertSame(4, substr_count($html, 'x-on:click="pilih('));
        $this->assertSame(1, substr_count($html, 'aria-pressed="true"'));
        $this->assertSame(3, substr_count($html, 'aria-pressed="false"'));
        // Tombol tidak lagi berupa tautan yang mengganti URL.
        $this->assertStringNotContainsString('periode=harian', $html);
        $this->assertStringNotContainsString('#aktivitas-konseling', $html);
    }

    public function test_peran_lain_tidak_mendapat_grafik_konseling(): void
    {
        $this->get(route('dashboard').'?periode=harian')->assertRedirect(route('login'));

        foreach (['konselor@ruangaman.test', 'pelapor@ruangaman.test'] as $email) {
            $response = $this->actingAs(User::where('email', $email)->firstOrFail())
                ->get(route('dashboard').'?periode=harian')
                ->assertOk()
                ->assertViewMissing('grafikKonseling')
                ->assertViewMissing('dataKonselingPerPeriode');

            $response->assertDontSee('Periode grafik aktivitas konseling');
        }
    }
}
