/**
 * PBI-18: Notifikasi tanpa pindah halaman.
 *
 * - panelNotifikasi: panel dropdown pada lonceng navbar. Memuat notifikasi
 *   terbaru, membuka isi pesan di tempat (otomatis ditandai dibaca), menandai
 *   belum dibaca, menghapus, dan menandai semua dibaca lewat fetch JSON.
 * - itemNotifikasi: perilaku yang sama untuk satu baris di halaman
 *   "Notifikasi Saya", sehingga isi pesan dibaca langsung di daftar.
 *
 * Setiap perubahan jumlah belum dibaca disiarkan lewat event
 * `notifikasi-jumlah` agar lencana lonceng dan halaman daftar tetap selaras.
 */

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function kirim(url, method = 'GET') {
    const respons = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        },
        credentials: 'same-origin',
    });

    if (respons.status === 401 || respons.status === 419) {
        throw new Error('Sesi Anda berakhir. Muat ulang halaman lalu masuk kembali.');
    }
    if (!respons.ok) {
        throw new Error('Gagal memproses notifikasi. Coba lagi.');
    }

    return respons.json();
}

const siarkanJumlah = (jumlah) => window.dispatchEvent(new CustomEvent('notifikasi-jumlah', { detail: { jumlah } }));

/**
 * Menyelaraskan lencana menu "Notifikasi" di sidebar (dirender server oleh
 * PKBC-66) tanpa mengubah markup sidebar: cari tautan ke halaman notifikasi
 * lalu perbarui/ sembunyikan lencananya.
 */
function selaraskanLencanaSidebar(urlIndex, jumlah) {
    document.querySelectorAll(`#sidebar-navigasi a[href="${urlIndex}"] .bg-safety-rose`).forEach((el) => {
        el.textContent = jumlah > 99 ? '99+' : String(jumlah);
        el.hidden = jumlah === 0;
    });
}

export default function registerNotifikasi(Alpine) {
    window.addEventListener('notifikasi-jumlah', (e) => {
        const urlIndex = document.getElementById('navbar-notifikasi')?.getAttribute('href');
        if (urlIndex) selaraskanLencanaSidebar(urlIndex, e.detail.jumlah);
    });

    Alpine.data('panelNotifikasi', ({ urlPanel, urlBacaSemua, jumlah = 0 }) => ({
        open: false,
        tab: 'semua',
        items: [],
        jumlah,
        memuat: false,
        sudahDimuat: false,
        galat: '',
        terbuka: null,
        konfirmasiHapus: null,
        pesanStatus: '',

        get lencana() {
            return this.jumlah > 99 ? '99+' : String(this.jumlah);
        },

        toggle() {
            this.open ? this.tutup() : this.bukaPanel();
        },

        bukaPanel() {
            this.open = true;
            this.muat();
        },

        tutup() {
            this.open = false;
            this.terbuka = null;
            this.konfirmasiHapus = null;
        },

        async muat() {
            this.memuat = true;
            this.galat = '';
            try {
                const url = this.tab === 'belum-dibaca' ? `${urlPanel}?status=belum-dibaca` : urlPanel;
                const data = await kirim(url);
                this.items = data.notifikasi;
                this.setJumlah(data.jumlah_belum_dibaca);
                this.sudahDimuat = true;
            } catch (e) {
                this.galat = e.message;
            } finally {
                this.memuat = false;
            }
        },

        gantiTab(tab) {
            if (this.tab === tab) return;
            this.tab = tab;
            this.terbuka = null;
            this.konfirmasiHapus = null;
            this.muat();
        },

        setJumlah(jumlah) {
            this.jumlah = jumlah;
            siarkanJumlah(jumlah);
        },

        perbarui(item, data) {
            if (data.notifikasi) Object.assign(item, data.notifikasi);
            this.setJumlah(data.jumlah_belum_dibaca);
            this.pesanStatus = data.pesan;
        },

        async bukaItem(item) {
            this.konfirmasiHapus = null;
            this.terbuka = this.terbuka === item.id ? null : item.id;
            if (this.terbuka === item.id && !item.dibaca) {
                await this.tandai(item, true);
            }
        },

        async tandai(item, dibaca) {
            try {
                this.perbarui(item, await kirim(dibaca ? item.url_baca : item.url_belum_dibaca, 'PATCH'));
            } catch (e) {
                this.galat = e.message;
            }
        },

        async hapus(item) {
            try {
                const data = await kirim(item.url_hapus, 'DELETE');
                this.items = this.items.filter((i) => i.id !== item.id);
                this.terbuka = null;
                this.konfirmasiHapus = null;
                this.perbarui(item, data);
            } catch (e) {
                this.galat = e.message;
            }
        },

        async bacaSemua() {
            try {
                const data = await kirim(urlBacaSemua, 'PATCH');
                this.items.forEach((i) => { i.dibaca = true; });
                this.perbarui(null, data);
            } catch (e) {
                this.galat = e.message;
            }
        },
    }));

    Alpine.data('itemNotifikasi', ({ dibaca, urlBaca, urlBelumDibaca }) => ({
        dibaca,
        luas: false,
        galat: '',

        async bukaItem() {
            this.luas = !this.luas;
            if (this.luas && !this.dibaca) await this.tandai(true);
        },

        async tandai(dibaca) {
            try {
                const data = await kirim(dibaca ? urlBaca : urlBelumDibaca, 'PATCH');
                this.dibaca = data.notifikasi.dibaca;
                this.galat = '';
                siarkanJumlah(data.jumlah_belum_dibaca);
            } catch (e) {
                this.galat = e.message;
            }
        },
    }));
}
