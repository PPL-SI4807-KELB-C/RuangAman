import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import registerNotifikasi from './notifikasi';

window.Alpine = Alpine;

/**
 * Keluar Cepat (FR-28) — satu perilaku untuk semua layout.
 * - Klik tombol "Keluar cepat" atau tekan Esc dua kali (dalam 1,2 detik).
 * - Esc sekali tidak memicu apa pun, supaya Esc tetap aman dipakai menutup modal/menu.
 * - Mengakhiri sesi (logout) bila ada, mengosongkan sessionStorage, lalu pindah ke situs netral.
 */
Alpine.data('quickExit', (logoutUrl = '/logout', redirectTo = 'https://www.google.com') => ({
    armed: false,
    armTimer: null,

    handleEscape() {
        if (this.armed) {
            this.exitNow();
            return;
        }

        this.armed = true;
        clearTimeout(this.armTimer);
        this.armTimer = setTimeout(() => {
            this.armed = false;
        }, 1200);
    },

    exitNow() {
        try {
            sessionStorage.clear();
        } catch (e) {
            // abaikan: storage bisa diblokir peramban
        }

        const leave = () => window.location.replace(redirectTo);
        const token = document.querySelector('meta[name=csrf-token]')?.content;

        if (!token) {
            leave();
            return;
        }

        fetch(logoutUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
            keepalive: true,
        })
            .catch(() => {})
            .finally(leave);
    },
}));

/**
 * Sidebar navigasi (PKBC-66).
 * - sidebarOpen: laci di layar kecil (< 1024 px), dibuka tombol "Buka menu" di header.
 * - ciut: mode ikon di layar lebar; pilihan disimpan di peramban supaya tetap sama antarhalaman.
 */
Alpine.data('navSidebar', () => ({
    sidebarOpen: false,
    ciut: false,
    layarLebar: true,

    init() {
        const media = window.matchMedia('(min-width: 1024px)');
        this.layarLebar = media.matches;
        media.addEventListener?.('change', (e) => {
            this.layarLebar = e.matches;
            if (e.matches) {
                this.sidebarOpen = false;
            }
        });

        try {
            this.ciut = localStorage.getItem('ruangaman.sidebar.ciut') === '1';
        } catch (e) {
            this.ciut = false;
        }
    },

    alihCiut() {
        this.ciut = !this.ciut;
        try {
            localStorage.setItem('ruangaman.sidebar.ciut', this.ciut ? '1' : '0');
        } catch (e) {
            // abaikan: storage bisa diblokir peramban
        }
    },
}));

/** Salin teks ke clipboard dengan umpan balik singkat (dipakai kode laporan). */
Alpine.data('copyText', (text) => ({
    copied: false,

    async copy() {
        try {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            setTimeout(() => {
                this.copied = false;
            }, 2000);
        } catch (e) {
            this.copied = false;
        }
    },
}));

/**
 * Grafik dashboard (FR-04, FR-05, FR-06) memakai Chart.js.
 * Konfigurasi dikirim dari controller sebagai JSON; kanvas diberi aria-label dan
 * angka yang sama tetap tampil sebagai teks di kartu, jadi grafik bukan satu-satunya sumber informasi.
 */
Alpine.data('grafik', (config) => ({
    chart: null,

    init() {
        this.chart = new Chart(this.$refs.kanvas, config);
    },

    destroy() {
        this.chart?.destroy();
    },
}));

/**
 * Grafik dengan filter periode (FR-04, aktivitas konseling di dashboard Admin).
 * Data semua periode dikirim sekaligus dari controller; tombol filter hanya mengganti
 * isi grafik di tempat (chart.update) — tanpa reload dan tanpa mengubah URL.
 * Pilihan disimpan di sessionStorage agar bertahan setelah refresh pada tab yang sama.
 * Instans Chart disimpan di luar state Alpine agar tidak dibungkus proxy reaktif.
 */
Alpine.data('grafikPeriode', (config, perPeriode, periodeAwal) => {
    let chart = null;
    const kunciPenyimpanan = 'ruangaman.dashboard.periode-konseling';
    const parameterUrl = new URL(window.location.href).searchParams;
    const adaPeriodeDiUrl = parameterUrl.has('periode') || parameterUrl.has('periode[]');

    let periodeTersimpan = null;
    try {
        periodeTersimpan = window.sessionStorage.getItem(kunciPenyimpanan);
    } catch {
        // Grafik tetap berjalan jika penyimpanan sesi tidak tersedia.
    }

    const periodeAwalAktif = !adaPeriodeDiUrl && perPeriode[periodeTersimpan]
        ? periodeTersimpan
        : periodeAwal;

    return {
        periode: periodeAwalAktif,

        get aktif() {
            return perPeriode[this.periode];
        },

        init() {
            const dataAwalAktif = perPeriode[this.periode];
            config.data.labels = [...dataAwalAktif.labels];
            config.data.datasets[0].data = [...dataAwalAktif.data];
            chart = new Chart(this.$refs.kanvas, config);
        },

        pilih(periode) {
            if (!perPeriode[periode] || periode === this.periode) {
                return;
            }

            this.periode = periode;
            try {
                window.sessionStorage.setItem(kunciPenyimpanan, periode);
            } catch {
                // Pilihan saat ini tetap diterapkan walau tidak bisa disimpan untuk refresh.
            }
            chart.data.labels = [...perPeriode[periode].labels];
            chart.data.datasets[0].data = [...perPeriode[periode].data];
            chart.update();
        },

        destroy() {
            chart?.destroy();
        },
    };
});

/**
 * Animasi muncul saat di-scroll.
 * html.ra-anim dipasang skrip di <head> layout (dilewati untuk "kurangi gerakan" dan Dusk).
 * - [data-masuk]: animasi sekali saat halaman dibuka.
 * - [data-reveal]: muncul saat masuk layar; data-delay (ms) membuat efek berurutan.
 */
function pasangAnimasiMuncul() {
    if (!document.documentElement.classList.contains('ra-anim')) {
        return;
    }

    document.querySelectorAll('[data-masuk], [data-reveal]').forEach((el) => {
        if (el.dataset.delay) {
            el.style.setProperty('--ra-delay', `${el.dataset.delay}ms`);
        }
    });

    const target = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        target.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );

    target.forEach((el) => observer.observe(el));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', pasangAnimasiMuncul);
} else {
    pasangAnimasiMuncul();
}

// PBI-18: panel notifikasi lonceng & baca notifikasi di tempat
registerNotifikasi(Alpine);

Alpine.start();
