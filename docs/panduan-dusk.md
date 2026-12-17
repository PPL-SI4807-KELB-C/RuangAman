# Panduan Testing Laravel Dusk RuangAman (Cross Testing)

Setiap anggota menulis test Laravel Dusk untuk fitur **milik pasangannya**, menjalankannya, lalu mencatat hasilnya di [Google Sheets UAT](https://docs.google.com/spreadsheets/d/15eROODjiv8t75e8rBAag1_bYsyy8TPIG6UeqZwNI3CY/edit). Tidak ada yang menguji fitur buatannya sendiri.

| Penguji | Menguji fitur milik | Test case UAT | File Dusk yang ditulis |
| --- | --- | --- | --- |
| Fauzi | Ghalib: Fondasi Auth, PBI-01, 02, 03 | UAT-001 s.d. 013 | `FondasiAuthTest`, `KontenInformasiTest` |
| Ghalib | Fauzi: PBI-16, 17, 18 | UAT-014 s.d. 017, 020, 021, 056 s.d. 059 | `PelaporanKasusTest`, `NotifikasiTest` |
| Altaf | Glen: PBI-04, 05, 06 | UAT-022 s.d. 028, 039 s.d. 042 | `PenangananKasusTest`, `KegiatanEdukasiTest` |
| Glen | Altaf: PBI-13, 14, 15 | UAT-029 s.d. 038 | `KonselingTest` |
| Haqi | Niky: PBI-10, 11, 12 + Integrasi | UAT-043 s.d. 047, 018, 019, 061 s.d. 063 | `ArtikelTest`, `IntegrasiTest` |
| Niky | Haqi: PBI-07, 08, 09 + Dashboard | UAT-048 s.d. 055, 060 | `PusatBantuanTest`, `DashboardTest` |

Tiga aturan yang tidak boleh dilanggar:

1. **Dusk wajib memakai database SQLite sendiri.** Setiap test Dusk menghapus lalu mengisi ulang database. Kalau diarahkan ke TiDB bersama, data tim hilang.
2. **Tiap orang hanya mengubah file test miliknya.** Jangan ubah `composer.json`, `tests/DuskTestCase.php`, atau file test orang lain, supaya tidak konflik.
3. **Kalau test gagal karena bug, jangan perbaiki kode fiturnya sendiri.** Catat di sheet Defect, lalu kabari pemilik fitur.

## Langkah 0 — pemasangan Dusk (sudah selesai)

Dusk sudah dipasang sekali untuk seluruh tim (`laravel/dusk` di `require-dev`, `tests/DuskTestCase.php`, folder `tests/Browser`, contoh test, dan `.env.dusk.example`). Anggota **tidak perlu** menjalankan `composer require` atau `php artisan dusk:install`.

## Langkah 1 — persiapan di laptop tiap anggota

Contoh perintah memakai Command Prompt Windows dengan folder proyek `D:\RuangAman`; sesuaikan dengan folder kalian.

1. Ambil kode terbaru dan pasang dependensi:
   ```
   git checkout develop
   git pull
   composer install
   npm install
   npm run build
   ```
2. Buat database khusus Dusk (file kosong):
   ```
   type nul > database\dusk.sqlite
   ```
3. Salin `.env.dusk.example` menjadi `.env.dusk.local`, lalu isi:
   - `APP_KEY=` persis sama dengan `APP_KEY` di `.env` kalian.
   - `DB_DATABASE=` dengan **path lengkap**, misalnya `D:\RuangAman\database\dusk.sqlite`.
4. Pastikan `DB_CONNECTION=sqlite`. Jangan pernah menyalin pengaturan TiDB ke file ini.
5. Bersihkan cache konfigurasi: `php artisan config:clear`
6. Cocokkan ChromeDriver dengan Chrome di laptop: `php artisan dusk:chrome-driver --detect`
7. Uji coba dengan dua terminal. Terminal 1: `php artisan serve`. Terminal 2: `php artisan dusk`. Kalau test contoh lulus, laptop siap.

Selama `php artisan dusk` berjalan, Dusk menukar `.env` dengan `.env.dusk.local` sementara, jadi server di terminal 1 ikut memakai SQLite. Setelah selesai, `.env` dikembalikan.

## Langkah 2 — menulis test dari test case UAT

Satu test case UAT = satu method test. Kolom **Test Steps** di sheet menjadi urutan perintah Dusk, kolom **Expected Result** menjadi `assert...`.

1. Buat branch: `git checkout -b test/PKBC-8-dusk-<nama>` (contoh: `test/PKBC-8-dusk-fauzi`).
2. Buat file test sesuai tabel di atas, misalnya `php artisan dusk:make KontenInformasiTest`.
3. Beri nama method dengan nomor UAT-nya, misalnya `test_uat_010_admin_tambah_istilah_glosarium`.
4. Tulis komentar strategi pengujian (partisi yang diuji) di atas kelas, sesuai Modul 3 hal. 13.
5. Login memakai `loginAs` dengan akun seeder: `admin@ruangaman.test`, `konselor@ruangaman.test`, `pelapor@ruangaman.test` (password `password`).
6. Ambil nama field dari atribut `name="..."` di file Blade, dan teks tombol persis seperti yang tampil di layar.
7. Setelah `press()` atau `clickLink()` yang berpindah halaman, **selalu** tunggu halaman berikutnya dengan `waitForLocation()` atau `waitForText()` sebelum `assert...`. Tanpa itu test bisa gagal acak dengan `StaleElementReferenceException`.

Contoh UAT-010 (Admin menambah istilah glosarium):

```php
<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi pengujian (E2E, black-box) PBI-01 s.d. PBI-03.
 * Partisi: data valid tersimpan; field wajib kosong ditolak.
 * Data uji dari DatabaseSeeder (password: "password").
 */
class KontenInformasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Jalankan DatabaseSeeder setelah migrasi agar akun uji tersedia. */
    protected $seed = true;

    public function test_uat_010_admin_tambah_istilah_glosarium(): void
    {
        $admin = User::where('email', 'admin@ruangaman.test')->first();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/admin/glosarium/create')
                ->type('istilah', 'Istilah Uji Dusk')
                ->type('definisi', 'Definisi singkat untuk pengujian otomatis.')
                ->select('status_publikasi', 'published')
                ->press('Simpan Istilah')
                ->waitForLocation('/admin/glosarium')
                ->assertSee('berhasil ditambahkan');
        });
    }
}
```

| Kebutuhan | Perintah |
| --- | --- |
| Masuk sebagai peran tertentu | `loginAs($user)` |
| Buka halaman | `visit('/admin/artikel')` |
| Isi input atau textarea | `type('name_field', 'isi')` |
| Pilih dropdown | `select('name_field', 'value')` |
| Pilih radio | `radio('name_field', 'value')` |
| Unggah lampiran | `attach('name_field', base_path('tests/Browser/fixtures/bukti.jpg'))` |
| Klik tombol atau tautan | `press('Teks Tombol')`, `clickLink('Teks Tautan')` |
| Hapus yang memakai konfirmasi | `press('Hapus')` lalu `acceptDialog()` |
| Cek hasil | `assertPathIs()`, `assertSee()`, `assertDontSee()` |
| Tunggu halaman berikutnya setelah `press()` (**wajib**) | `waitForLocation('/dashboard')` atau `waitForText('berhasil')` |

## Langkah 3 — menjalankan test dan mencatat hasil

1. Terminal 1: `php artisan serve` (biarkan terbuka).
2. Terminal 2: `php artisan dusk tests/Browser/KontenInformasiTest.php`, atau satu test saja dengan `php artisan dusk --filter=test_uat_010`.
3. Di Google Sheets UAT, filter kolom **PIC Tester** dengan nama sendiri, lalu isi:

| Kolom | Diisi dengan |
| --- | --- |
| Status | `Passed` kalau lulus, `Failed` kalau gagal karena fitur, `Blocked` kalau fitur belum ada |
| Actual Result | Apa yang terjadi, singkat. Untuk Failed, tulis pesan error dari Dusk |
| Test Date | Tanggal menjalankan test |
| Evidence & Notes | Nama file dan method test, plus link screenshot |

4. Kalau Failed: screenshot otomatis tersimpan di `tests/Browser/screenshots/`. Unggah ke Drive, tempel link-nya, tambahkan baris di sheet **Defect & PR Traceability**, lalu kabari pemilik fitur.
5. Pastikan dulu test-nya yang benar. Test bisa gagal karena salah nama field atau teks tombol; cek halamannya di browser sebelum mencatat Failed.

## Langkah 4 — commit dan PR

1. Commit **hanya** file test milik sendiri di `tests/Browser/` (dan gambar uji di `tests/Browser/fixtures/` bila perlu). Jangan commit `.env.dusk.local`, `database/dusk.sqlite`, atau isi folder `screenshots`.
2. Jalankan `php artisan test` sebelum push.
3. Contoh:
   ```
   git add tests/Browser/KontenInformasiTest.php
   git commit -m "[PKBC-8] test(dusk): tambah test E2E UAT-008 s.d. 013"
   git push -u origin test/PKBC-8-dusk-fauzi
   ```
4. Buat PR ke `develop` berjudul `[PKBC-8] ...`, tulis daftar UAT dan hasil `php artisan dusk` di deskripsi.
5. **Jangan merge sendiri.** PM yang mereview dan squash merge.

Branch wajib diawali `test/`, bukan `feature/`. Automation Jira memindahkan issue ke Done saat PR dari branch `feature/` di-merge.

## Kendala umum dan solusinya

| Gejala | Penyebab | Solusi |
| --- | --- | --- |
| `'php' is not recognized` / `'composer' is not recognized` | PHP Laragon tidak ada di PATH | Jalankan dari **Terminal Laragon**, atau tambahkan `C:\laragon\bin\php\php-8.3.x` dan `C:\laragon\bin\composer` ke PATH |
| Muncul dialog `php.exe - Bad Image ... php_redis.dll` | Windows Security memblokir ekstensi redis Laragon | Laragon → PHP → Extensions → hilangkan centang **redis** (RuangAman tidak memakai redis) |
| `could not find driver (Connection: sqlite ...)` | Ekstensi SQLite belum aktif di PHP Laragon | Laragon → PHP → Extensions → centang **pdo_sqlite** dan **sqlite3** |
| `StaleElementReferenceException` | `assert...` dijalankan saat halaman masih berpindah | Tambahkan `waitForLocation()` / `waitForText()` setelah `press()` |
| `This version of ChromeDriver only supports Chrome version ...` | Versi ChromeDriver tidak cocok dengan Chrome | `php artisan dusk:chrome-driver --detect` |
| `Failed to connect to localhost port 8000` | Server belum jalan atau `APP_URL` berbeda | Jalankan `php artisan serve`; `APP_URL=http://127.0.0.1:8000` |
| `No application encryption key has been specified` | `APP_KEY` di `.env.dusk.local` kosong | Salin `APP_KEY` dari `.env` |
| `Database file at path [...] does not exist` | `dusk.sqlite` belum ada atau path pendek | `type nul > database\dusk.sqlite`, isi path lengkap |
| Data tim berubah atau test berjalan di TiDB | Cache konfigurasi menyimpan pengaturan TiDB | **Hentikan test**, `php artisan config:clear`, cek `.env.dusk.local`, kabari PM |
| `Vite manifest not found` | Aset belum dibangun | `npm run build` |
| `Unable to locate element` | Nama field atau teks tombol tidak sama | Cek `name="..."` di Blade dan teks tombol di layar |
| `loginAs` tidak bekerja | `APP_ENV` bukan `local`/`testing` | `APP_ENV=testing` di `.env.dusk.local` |
| Halaman lacak error 429 | Pembatasan percobaan di rute lacak | Tunggu satu menit atau jalankan dengan `--filter` |
| Setelah Dusk berhenti mendadak, aplikasi memakai SQLite | `.env` belum dikembalikan | Jalankan `php artisan dusk` lagi sampai selesai, atau salin `.env.backup` menjadi `.env` |

Kalau masih buntu, kirim screenshot error dan isi `tests/Browser/screenshots/` ke grup, sebutkan nomor UAT-nya.
