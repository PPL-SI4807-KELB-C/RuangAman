<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\KategoriArtikel;
use App\Models\User;
use Database\Seeders\ArtikelSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KategoriArtikelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman artikel (publik, kategori, & admin) serta factory/seeder terkait.
 */
class ArtikelHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_daftar_artikel_publik_dapat_dibuka_dengan_dan_tanpa_filter(): void
    {
        $this->get(route('artikel.index'))
            ->assertOk()
            ->assertSee('Temukan informasi untuk memahami dan bertindak aman')
            ->assertSee('Semua kategori')
            ->assertSee(route('artikel.kategori', 'pencegahan'));

        $this->get(route('artikel.index', ['search' => 'kata-yang-tidak-mungkin-ada-zzz', 'kategori_id' => 999]))
            ->assertOk()
            ->assertSee('Artikel belum ditemukan');
    }

    public function test_halaman_artikel_per_kategori_menampilkan_artikel_terpublikasi_sesuai_kategori(): void
    {
        $pencegahan = KategoriArtikel::where('nama_kategori', 'Pencegahan')->firstOrFail();
        $pemulihan = KategoriArtikel::where('nama_kategori', 'Pemulihan')->firstOrFail();
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();

        $drafPencegahan = Artikel::factory()
            ->draft()
            ->untukKategori($pencegahan)
            ->olehPenulis($admin)
            ->create(['judul' => 'Draf Rahasia Pencegahan']);

        $this->get(route('artikel.kategori', $pencegahan->slug()))
            ->assertOk()
            ->assertSee($pencegahan->nama_kategori)
            ->assertSee('Mengenal Bentuk-Bentuk Kekerasan Berbasis Gender')
            ->assertDontSee($drafPencegahan->judul)
            ->assertDontSee('Menyusun Rencana Keselamatan Pribadi');

        $this->get(route('artikel.kategori', [$pencegahan->slug(), 'search' => 'Bukti']))
            ->assertOk()
            ->assertSee('Langkah Aman Menyimpan Bukti di Ranah Digital')
            ->assertDontSee('Mengenal Bentuk-Bentuk Kekerasan Berbasis Gender');

        $this->get(route('artikel.kategori', $pemulihan->slug()))
            ->assertOk()
            ->assertSee('Menyusun Rencana Keselamatan Pribadi');

        $this->get(route('artikel.kategori', 'kategori-tidak-ditemukan'))->assertNotFound();
    }

    public function test_halaman_kategori_kosong_menampilkan_empty_state(): void
    {
        $kategoriKosong = KategoriArtikel::factory()->create([
            'nama_kategori' => 'Dukungan Komunitas',
            'deskripsi' => 'Kategori uji tanpa artikel terpublikasi.',
        ]);

        $this->get(route('artikel.kategori', $kategoriKosong->slug()))
            ->assertOk()
            ->assertSee('Dukungan Komunitas')
            ->assertSee('Belum ada artikel di kategori ini');
    }

    public function test_halaman_detail_artikel_menampilkan_artikel_terkait_dan_tautan_kategori(): void
    {
        $artikel = Artikel::where('slug', 'mengenal-bentuk-bentuk-kekerasan-berbasis-gender')->firstOrFail();

        $this->get(route('artikel.show', $artikel))
            ->assertOk()
            ->assertSee('Artikel Terkait')
            ->assertSee('Langkah Aman Menyimpan Bukti di Ranah Digital')
            ->assertSee(route('artikel.kategori', $artikel->kategori->slug()));
    }

    public function test_halaman_admin_artikel_dapat_dibuka_tanpa_label_internal(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->firstOrFail();
        $artikel = Artikel::firstOrFail();

        $this->actingAs($admin);

        $this->get(route('admin.artikel.index'))
            ->assertOk()
            ->assertSee('Manajemen Artikel Edukasi')
            ->assertDontSee('PBI-10')
            ->assertDontSee('Niky');

        $this->get(route('admin.artikel.create'))
            ->assertOk()
            ->assertDontSee('PBI-10')
            ->assertDontSee('Niky');

        $this->get(route('admin.artikel.show', $artikel))
            ->assertOk()
            ->assertDontSee('PBI-10')
            ->assertDontSee('Niky');

        $this->get(route('admin.artikel.edit', $artikel))
            ->assertOk()
            ->assertDontSee('PBI-10')
            ->assertDontSee('Niky');
    }

    public function test_factory_dan_seeder_kategori_serta_artikel_idempoten(): void
    {
        $kategori = KategoriArtikel::factory()->create();
        $artikel = Artikel::factory()->published()->untukKategori($kategori)->create();

        $this->assertDatabaseHas('kategori_artikel', ['kategori_id' => $kategori->kategori_id]);
        $this->assertDatabaseHas('artikel', ['artikel_id' => $artikel->artikel_id, 'status_publikasi' => Artikel::STATUS_PUBLISHED]);

        $jumlahKategori = KategoriArtikel::count();
        $jumlahArtikel = Artikel::count();

        $this->seed(KategoriArtikelSeeder::class);
        $this->seed(ArtikelSeeder::class);

        $this->assertSame($jumlahKategori, KategoriArtikel::count());
        $this->assertSame($jumlahArtikel, Artikel::count());
    }
}
