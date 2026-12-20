{{--
    PBI-18: Panel notifikasi pada lonceng navbar.
    Notifikasi dibaca dan dikelola langsung di panel ini tanpa berpindah halaman.
    Halaman "Notifikasi Saya" tetap tersedia lewat tautan di bawah panel untuk riwayat lengkap & filter.
    Tanpa JavaScript, lonceng tetap berupa tautan ke halaman daftar notifikasi.
--}}
@php($jumlahAwal = (int) ($jumlahNotifikasiBelumDibaca ?? 0))
<div class="hidden sm:relative sm:block"
     x-data="panelNotifikasi({{ Js::from([
         'urlPanel' => route('notifikasi.panel'),
         'urlBacaSemua' => route('notifikasi.baca-semua'),
         'jumlah' => $jumlahAwal,
     ]) }})"
     @click.outside="tutup()"
     @keydown.escape="tutup()"
     @notifikasi-jumlah.window="jumlah = $event.detail.jumlah">

    <a href="{{ route('notifikasi.index') }}"
       id="navbar-notifikasi"
       role="button"
       title="Notifikasi"
       aria-haspopup="dialog"
       aria-controls="panel-notifikasi"
       :aria-expanded="open.toString()"
       aria-label="Notifikasi{{ $jumlahAwal > 0 ? ' (' . $jumlahAwal . ' belum dibaca)' : '' }}"
       :aria-label="jumlah > 0 ? `Notifikasi (${jumlah} belum dibaca)` : 'Notifikasi'"
       @click.prevent="toggle()"
       class="relative hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border transition-colors sm:inline-flex hover:bg-neutral-50 hover:text-neutral-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
       :class="open ? 'border-neutral-900 bg-neutral-50 text-neutral-900' : 'border-neutral-200 text-neutral-700'">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ \App\Models\Notifikasi::IKON_DEFAULT }}" />
        </svg>
        <span x-show="jumlah > 0" @if ($jumlahAwal === 0) x-cloak @endif class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center" aria-hidden="true">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-safety-rose opacity-60 motion-reduce:hidden"></span>
            <span class="relative inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-safety-rose px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white"
                  x-text="lencana">{{ $jumlahAwal > 99 ? '99+' : $jumlahAwal }}</span>
        </span>
    </a>

    <div id="panel-notifikasi"
         role="dialog"
         aria-label="Panel notifikasi"
         x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="absolute inset-x-3 top-full z-50 mt-1 overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-xl sm:inset-x-auto sm:right-0 sm:mt-2 sm:w-[26rem]">

        {{-- Kepala panel --}}
        <div class="flex items-center justify-between gap-3 px-4 pb-3 pt-4">
            <h2 class="text-base font-semibold text-neutral-900">Notifikasi</h2>
            <button type="button"
                    x-show="jumlah > 0"
                    @click="bacaSemua()"
                    class="text-xs font-medium text-brand-700 underline-offset-2 hover:text-brand-800 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 rounded">
                Tandai semua dibaca
            </button>
        </div>

        {{-- Tab status --}}
        <div class="px-4 pb-3">
            <div class="grid grid-cols-2 rounded-full border border-neutral-200 bg-neutral-50 p-1 text-sm" role="tablist" aria-label="Filter notifikasi">
                <button type="button" role="tab" :aria-selected="(tab === 'semua').toString()" @click="gantiTab('semua')"
                        class="rounded-full px-3 py-1.5 font-medium transition"
                        :class="tab === 'semua' ? 'bg-neutral-900 text-white shadow-sm' : 'text-neutral-600 hover:text-neutral-900'">
                    Semua
                </button>
                <button type="button" role="tab" :aria-selected="(tab === 'belum-dibaca').toString()" @click="gantiTab('belum-dibaca')"
                        class="inline-flex items-center justify-center gap-1.5 rounded-full px-3 py-1.5 font-medium transition"
                        :class="tab === 'belum-dibaca' ? 'bg-neutral-900 text-white shadow-sm' : 'text-neutral-600 hover:text-neutral-900'">
                    Belum dibaca
                    <span x-show="jumlah > 0" x-text="lencana"
                          class="rounded-full px-1.5 text-[11px] font-semibold"
                          :class="tab === 'belum-dibaca' ? 'bg-white/20 text-white' : 'bg-brand-100 text-brand-800'"></span>
                </button>
            </div>
        </div>

        <p class="sr-only" role="status" aria-live="polite" x-text="pesanStatus"></p>

        {{-- Isi --}}
        <div class="max-h-[min(28rem,calc(100vh-14rem))] overflow-y-auto overscroll-contain border-t border-neutral-100">
            <template x-if="galat">
                <div class="m-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-safety-rose" role="alert">
                    <span x-text="galat"></span>
                    <button type="button" class="ml-1 font-semibold underline" @click="muat()">Coba lagi</button>
                </div>
            </template>

            <template x-if="memuat && !sudahDimuat">
                <ul class="divide-y divide-neutral-100" aria-hidden="true">
                    <template x-for="i in 3" :key="i">
                        <li class="flex gap-3 px-4 py-4">
                            <span class="h-9 w-9 shrink-0 animate-pulse rounded-full bg-neutral-100"></span>
                            <span class="flex-1 space-y-2">
                                <span class="block h-3 w-3/4 animate-pulse rounded bg-neutral-100"></span>
                                <span class="block h-3 w-1/3 animate-pulse rounded bg-neutral-100"></span>
                            </span>
                        </li>
                    </template>
                </ul>
            </template>

            <template x-if="sudahDimuat && items.length === 0 && !galat">
                <div class="px-6 py-10 text-center">
                    <svg class="mx-auto h-9 w-9 text-neutral-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ \App\Models\Notifikasi::IKON_DEFAULT }}" />
                    </svg>
                    <p class="mt-2 text-sm font-medium text-neutral-700"
                       x-text="tab === 'belum-dibaca' ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi.'"></p>
                </div>
            </template>

            <ul class="divide-y divide-neutral-100" role="list" x-show="items.length > 0" :aria-busy="memuat.toString()">
                <template x-for="item in items" :key="item.id">
                    <li class="relative transition-colors" :class="item.dibaca ? 'bg-white' : 'bg-brand-50/50'">
                        {{-- Baris ringkas: klik untuk membaca isi di tempat --}}
                        <button type="button"
                                @click="bukaItem(item)"
                                :aria-expanded="(terbuka === item.id).toString()"
                                :aria-controls="`isi-notifikasi-${item.id}`"
                                class="flex w-full items-start gap-3 px-4 py-3.5 text-left hover:bg-neutral-50 focus:outline-none focus-visible:bg-neutral-50 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
                                  :class="item.dibaca ? 'bg-neutral-100 text-neutral-500' : 'bg-brand-100 text-brand-700'">
                                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.ikon" />
                                </svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm leading-snug"
                                      :class="[item.dibaca ? 'font-medium text-neutral-700' : 'font-semibold text-neutral-900', terbuka === item.id ? '' : 'line-clamp-2']">
                                    <span class="sr-only" x-show="!item.dibaca">Belum dibaca: </span>
                                    <span x-text="item.judul"></span>
                                </span>
                                <span class="mt-0.5 block text-xs text-neutral-500">
                                    <span x-text="item.waktu_relatif"></span>
                                    <span aria-hidden="true"> · </span>
                                    <span x-text="item.label_tipe"></span>
                                </span>
                            </span>
                            <span class="mt-1.5 flex shrink-0 items-center gap-2">
                                <span x-show="!item.dibaca" class="h-2 w-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                                <svg class="h-4 w-4 text-neutral-400 transition-transform" :class="terbuka === item.id ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </span>
                        </button>

                        {{-- Isi lengkap + aksi, tampil di dalam panel --}}
                        <div x-show="terbuka === item.id" :id="`isi-notifikasi-${item.id}`" class="px-4 pb-4 pl-16">
                            <p class="whitespace-pre-line rounded-xl border border-neutral-200 bg-white px-3 py-2.5 text-sm leading-relaxed text-neutral-700" x-text="item.pesan"></p>
                            <p class="mt-1.5 text-[11px] text-neutral-400">Diterima <span x-text="item.waktu_lengkap"></span></p>

                            <div class="mt-3 flex flex-wrap items-center gap-2" x-show="konfirmasiHapus !== item.id">
                                <button type="button" @click="tandai(item, !item.dibaca)"
                                        class="rounded-full border border-neutral-300 bg-white px-3 py-1 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                                        x-text="item.dibaca ? 'Tandai belum dibaca' : 'Tandai dibaca'"></button>
                                <button type="button" @click="konfirmasiHapus = item.id"
                                        class="rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-medium text-safety-rose hover:bg-red-100">
                                    Hapus
                                </button>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-2 rounded-xl bg-red-50 px-3 py-2" x-show="konfirmasiHapus === item.id" role="alertdialog" aria-label="Konfirmasi hapus notifikasi">
                                <span class="mr-auto text-xs font-medium text-safety-rose">Hapus notifikasi ini?</span>
                                <button type="button" @click="konfirmasiHapus = null"
                                        class="rounded-full border border-neutral-300 bg-white px-3 py-1 text-xs font-medium text-neutral-700 hover:bg-neutral-50">Batal</button>
                                <button type="button" @click="hapus(item)"
                                        class="rounded-full bg-safety-rose px-3 py-1 text-xs font-semibold text-white hover:opacity-90">Ya, hapus</button>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        {{-- Kaki panel: riwayat lengkap & filter jenis ada di halaman Notifikasi Saya --}}
        <div class="border-t border-neutral-100 bg-neutral-50/60 px-4 py-3 text-center">
            <a href="{{ route('notifikasi.index') }}" class="text-sm font-medium text-neutral-900 underline underline-offset-2 hover:text-brand-700">
                Lihat semua notifikasi
            </a>
        </div>
    </div>
</div>
