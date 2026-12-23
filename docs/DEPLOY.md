# Deploy RuangAman Gratis (Render + TiDB Cloud)

Arsitektur: **Render** (web service Docker, paket Free) + **TiDB Cloud Serverless** (database kompatibel MySQL, gratis 5 GB).
Alternatif database: **Aiven for MySQL** (paket Free).

## 1. Siapkan database (TiDB Cloud Serverless)

1. Daftar di <https://tidbcloud.com> → **Create Cluster** → pilih *Serverless / Starter* (gratis), region **Singapore**.
2. Buka cluster → **Connect** → pilih *Connect with: General*, lalu **Generate Password**.
3. Catat: `HOST`, `PORT` (4000), `USER` (format `xxxx.root`), `PASSWORD`.
4. Buka **SQL Editor** dan jalankan `CREATE DATABASE ruangaman;`.

> TiDB memakai sertifikat publik, jadi cukup isi `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`.
> Jika memakai Aiven, unduh `ca.pem`, lalu tempel **seluruh isinya** ke env `DB_SSL_CA_CONTENT` (kosongkan `MYSQL_ATTR_SSL_CA`).

## 2. Buat web service di Render

1. Daftar di <https://render.com> dengan akun GitHub, lalu izinkan akses ke repo RuangAman.
2. **New → Blueprint** → pilih repo ini → Render membaca `render.yaml`.
   (Atau **New → Web Service** → Runtime *Docker* → Instance *Free*.)
3. Pilih branch yang akan dideploy (disarankan `develop`).
4. Isi environment variable yang ditandai `sync: false`:

| Key | Nilai |
|---|---|
| `APP_KEY` | hasil `php artisan key:generate --show` di laptop |
| `APP_URL` | `https://<nama-service>.onrender.com` |
| `DB_HOST` | host TiDB |
| `DB_PORT` | `4000` |
| `DB_DATABASE` | `ruangaman` |
| `DB_USERNAME` | user TiDB (`xxxx.root`) |
| `DB_PASSWORD` | password TiDB |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` (tambahkan manual) |

5. **Deploy**. Saat container start, `docker/entrypoint.sh` otomatis:
   cache config/route/view → `migrate --force` → seed data awal **hanya jika** tabel `users` kosong.
6. Buka `https://<nama-service>.onrender.com/up`. Jika tampil halaman sehat, deploy berhasil.

## 3. Email untuk Lupa Password (Brevo, gratis 300 email/hari)

Render Free memblokir port SMTP 25, 465, dan 587, jadi Gmail SMTP tidak bisa dipakai. Brevo menyediakan port 2525.

1. Daftar di <https://www.brevo.com>, lalu verifikasi satu alamat pengirim di menu **Senders**.
2. Buka **SMTP & API → SMTP**, catat *Login*, lalu buat **SMTP key** (bukan API key).
3. Isi di Render → **Environment**:

| Key | Nilai |
|---|---|
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST` | `smtp-relay.brevo.com` |
| `MAIL_PORT` | `2525` |
| `MAIL_USERNAME` | *Login* SMTP dari Brevo |
| `MAIL_PASSWORD` | SMTP key (rahasia, jangan di-commit) |
| `MAIL_FROM_ADDRESS` | alamat pengirim yang sudah diverifikasi |
| `MAIL_FROM_NAME` | `RuangAman` |

4. Pastikan `APP_URL` berisi URL publik, lalu uji dari `/lupa-password` dengan akun yang emailnya sungguhan
   (akun `@ruangaman.test` tidak punya kotak masuk). Jika gagal kirim, penyebabnya tercatat di tab **Logs**.

## 4. Setelah online (wajib)

- **Ganti kata sandi semua akun bawaan seeder** (admin, konselor, pelapor) lewat menu Akun Pengguna, karena kata sandi bawaannya diketahui umum dari kode seeder.
- Setiap kali push ke branch yang dipilih, Render akan deploy ulang otomatis.

## Batasan paket gratis

| Hal | Dampak |
|---|---|
| Render Free tidur setelah ±15 menit tanpa trafik | Akses pertama butuh ±30–60 detik untuk bangun |
| Disk Render bersifat sementara | **Lampiran laporan yang diunggah hilang** saat redeploy/restart. Untuk produksi, pakai S3/R2 |
| 750 jam instance/bulan | Cukup untuk satu service yang menyala terus |
| TiDB Serverless | Batas 5 GB penyimpanan dan kuota Request Unit bulanan |

Ini cocok untuk demo atau sprint review, belum untuk data korban sungguhan.

## Uji image secara lokal (opsional)

```bash
docker build -t ruangaman .
docker run -p 8080:8080 --env-file .env.production ruangaman
```
