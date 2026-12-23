# Sprint 2 Review: RuangAman

Dokumen ini merangkum hasil **PKBC Sprint 2** pada saat git freeze, 23 Desember 2026. Rencana awal ada di [sprint-2-planning.md](sprint-2-planning.md).

## 1. Ringkasan

| Item | Keterangan |
| :--- | :--- |
| Sprint (Jira) | PKBC Sprint 2 |
| Sprint Goal | Menyelesaikan PBI lanjutan, integrasi lintas modul, pengujian E2E, dan UAT |
| Status PBI | PBI-01 s.d. PBI-18, fondasi bersama, dan integrasi berstatus **Done** di Jira |
| Pengujian otomatis | 386 tes PHPUnit lulus |
| UAT | 65 skenario berstatus Passed |
| Defect | 13 defect hasil UAT, seluruhnya ditutup |
| Aplikasi | <https://ruangaman.onrender.com> |

## 2. Hasil per PBI

| Issue | PBI | PIC | Jira | Pull Request utama |
| :--- | :--- | :--- | :---: | :--- |
| PKBC-8 | Integrasi: dashboard, pelacakan publik, Quick Exit, UAT | Seluruh Tim | Done | #29, #31, #35, #62 |
| PKBC-13 | PBI-05 Kegiatan/Webinar Edukasi | Glen | Done | #3 |
| PKBC-14 | PBI-06 Log Penanganan Kasus | Glen | Done | #13, #15 |
| PKBC-16 | PBI-08 Layanan & Kontak Bantuan | Haqi | Done | #14, #21 |
| PKBC-17 | PBI-09 FAQ / Pusat Bantuan | Haqi | Done | #18 |
| PKBC-20 | PBI-12 Feedback Artikel | Niky | Done | #16, #24 |
| PKBC-22 | PBI-14 Jadwal Konseling | Altaf | Done | #20, #22 |
| PKBC-23 | PBI-15 Sesi Konseling | Altaf | Done | #23, #26, #59 |
| PKBC-26 | PBI-18 Notifikasi Sistem | Fauzi | Done | #19, #53, #57 |

## 3. Pengujian

- **Unit dan feature:** `php artisan test`, dijalankan otomatis di GitHub Actions pada setiap Pull Request.
- **E2E:** Laravel Dusk di `tests/Browser`, dijalankan di laptop anggota sesuai [panduan-dusk.md](../panduan-dusk.md). Dusk belum masuk CI.
- **Cross testing:** setiap modul diuji anggota selain pembuatnya. Bukti berupa screenshot di `tests/Browser/screenshots`.
- **Keamanan:** Trivy memindai dependensi dan secret pada CI.

## 4. Keterbatasan yang diketahui

- Email atur ulang kata sandi di hosting menunggu aktivasi akun penyedia email (PKBC-72). Alurnya sudah diuji dengan server SMTP lokal.
- Penyimpanan berkas di server gratis bersifat sementara, sehingga lampiran laporan dapat hilang saat server dimulai ulang.
- Server gratis tidur saat tidak dipakai, sehingga akses pertama lebih lambat.
