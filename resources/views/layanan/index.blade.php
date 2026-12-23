@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8 space-y-8" x-data="{
    deleteModalOpen: false,
    deleteType: '',
    deleteTitle: '',
    deleteTarget: '',
    deleteInstansi: '',
    deleteAction: '',
    openDelete(type, target, instansi, action) {
        this.deleteType = type;
        this.deleteTitle = type === 'layanan' ? 'Hapus layanan bantuan?' : 'Hapus kontak bantuan?';
        this.deleteTarget = target;
        this.deleteInstansi = instansi;
        this.deleteAction = action;
        this.deleteModalOpen = true;
    }
}">

    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="text-xs text-neutral-600">
        <ol class="flex items-center gap-2">
            <li>
                <a href="{{ route('instansi.index') }}" class="hover:text-neutral-900 hover:underline">Ruang admin</a>
            </li>
            <li aria-hidden="true">/</li>
            <li>
                <a href="{{ route('instansi.index') }}" class="hover:text-neutral-900 hover:underline">Instansi bantuan</a>
            </li>
            <li aria-hidden="true">/</li>
            <li class="text-neutral-900 font-medium" aria-current="page">Layanan & kontak</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="space-y-2">
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Layanan & kontak bantuan</h1>
        <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-neutral-600">Kelola pilihan pendampingan dan informasi kontak untuk setiap instansi.</p>
    </div>

    {{-- Instansi Selector Banner --}}
    <div class="rounded-xl bg-surface p-6">
        <div class="text-xs font-medium tracking-wider text-neutral-600 uppercase mb-2">INSTANSI BANTUAN</div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <div class="md:col-span-7">
                <div class="relative">
                    <select
                        aria-label="Pilih instansi bantuan"
                        class="w-full h-10 appearance-none rounded bg-white px-4 pr-10 text-sm font-medium text-neutral-900 outline outline-1 -outline-offset-1 outline-line-strong focus:outline-2 focus:outline-neutral-900 cursor-pointer"
                        onchange="if(this.value) window.location.href = this.value"
                    >
                        @foreach ($allInstansi as $item)
                            <option value="{{ route('instansi.layanan.index', $item) }}" @selected($item->instansi_id === $instansi->instansi_id)>
                                {{ $item->nama_instansi }}
                            </option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-neutral-900">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
            </div>
            <div class="md:col-span-5 md:pl-4 space-y-1">
                <div class="text-sm text-neutral-600">{{ $instansi->alamat }}</div>
                <div class="text-xs font-medium {{ $instansi->status === 'aktif' ? 'text-brand-700' : 'text-neutral-600' }}">
                    Status instansi: {{ $instansi->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION 1: LAYANAN BANTUAN --}}
    <section aria-labelledby="judul-layanan-bantuan" class="space-y-4 pt-2">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 id="judul-layanan-bantuan" class="text-lg font-bold tracking-tight text-neutral-900">Layanan bantuan</h2>
                <p class="text-sm text-neutral-600 mt-1">{{ $layanans->count() }} layanan tersedia pada instansi ini.</p>
            </div>
            <div>
                <a
                    href="{{ route('instansi.layanan.create', $instansi) }}"
                    class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                >
                    +  Tambah layanan
                </a>
            </div>
        </div>

        {{-- Layanan Table --}}
        <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-neutral-600">
                    <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 font-medium w-[280px]">NAMA LAYANAN</th>
                            <th scope="col" class="px-6 py-3.5 font-medium">DESKRIPSI</th>
                            <th scope="col" class="px-6 py-3.5 font-medium text-right w-[190px]">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200/70">
                        @forelse ($layanans as $layanan)
                            <tr class="min-h-[80px] transition-colors hover:bg-surface/70">
                                <td class="px-6 py-4 align-middle text-sm font-medium text-neutral-900 w-[280px]">
                                    {{ $layanan->nama_layanan }}
                                </td>
                                <td class="px-6 py-4 align-middle text-sm text-neutral-900 leading-relaxed">
                                    {{ $layanan->deskripsi }}
                                </td>
                                <td class="px-6 py-4 align-middle text-right whitespace-nowrap w-[190px]">
                                    <div class="flex items-center justify-end gap-4">
                                        <a
                                            href="{{ route('instansi.layanan.edit', [$instansi, $layanan]) }}"
                                            class="rounded-sm text-xs font-medium text-neutral-700 transition-colors hover:text-neutral-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                                        >
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            @click="openDelete('layanan', '{{ addslashes($layanan->nama_layanan) }}', '{{ addslashes($instansi->nama_instansi) }}', '{{ route('instansi.layanan.destroy', [$instansi, $layanan]) }}')"
                                            class="rounded-sm text-xs font-medium text-safety-rose transition-colors hover:text-safety-alert hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-12 text-center text-xs text-neutral-600">
                                    Belum ada layanan yang ditambahkan untuk instansi ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- SECTION 2: KONTAK BANTUAN --}}
    <section aria-labelledby="judul-kontak-bantuan" class="space-y-4 pt-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 id="judul-kontak-bantuan" class="text-lg font-bold tracking-tight text-neutral-900">Kontak bantuan</h2>
                <p class="text-sm text-neutral-600 mt-1">{{ $kontaks->count() }} kontak tersedia pada instansi ini.</p>
            </div>
            <div>
                <a
                    href="{{ route('instansi.kontak.create', $instansi) }}"
                    class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                >
                    +  Tambah kontak
                </a>
            </div>
        </div>

        {{-- Kontak Table --}}
        <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-neutral-600">
                    <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 font-medium w-[150px]">JENIS KONTAK</th>
                            <th scope="col" class="px-6 py-3.5 font-medium w-[340px]">NILAI KONTAK</th>
                            <th scope="col" class="px-6 py-3.5 font-medium">KETERANGAN</th>
                            <th scope="col" class="px-6 py-3.5 font-medium text-right w-[190px]">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200/70">
                        @forelse ($kontaks as $kontak)
                            <tr class="h-16 transition-colors hover:bg-surface/70">
                                <td class="px-4 py-4 align-middle text-sm text-neutral-900 w-[150px]">
                                    {{ $kontak->label_jenis_kontak }}
                                </td>
                                <td class="px-4 py-4 align-middle text-sm text-neutral-900 font-medium w-[340px] break-all">
                                    {{ $kontak->nilai_kontak }}
                                </td>
                                <td class="px-4 py-4 align-middle text-sm text-neutral-900">
                                    {{ $kontak->keterangan ?? '—' }}
                                </td>
                                <td class="px-4 py-4 align-middle text-right whitespace-nowrap w-[190px]">
                                    <div class="flex items-center justify-end gap-4">
                                        <a
                                            href="{{ route('instansi.kontak.edit', [$instansi, $kontak]) }}"
                                            class="rounded-sm text-xs font-medium text-neutral-700 transition-colors hover:text-neutral-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                                        >
                                            Ubah
                                        </a>
                                        <button
                                            type="button"
                                            @click="openDelete('kontak', '{{ addslashes($kontak->label_jenis_kontak . ' · ' . $kontak->nilai_kontak) }}', '{{ addslashes($instansi->nama_instansi) }}', '{{ route('instansi.kontak.destroy', [$instansi, $kontak]) }}')"
                                            class="rounded-sm text-xs font-medium text-safety-rose transition-colors hover:text-safety-alert hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-12 text-center text-sm text-neutral-600">
                                    Belum ada kontak yang ditambahkan untuk instansi ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Footer note --}}
    <div class="text-xs text-neutral-600 pt-4">
        Data contoh · Nama, alamat, layanan, nomor, dan situs pada rancangan ini bersifat fiktif.
    </div>

    {{-- FIGMA-EXACT DELETE MODAL (Alpine.js) --}}
    <div
        x-show="deleteModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-title"
    >
        {{-- Backdrop with 0.30 opacity #1C1917 --}}
        <div
            x-show="deleteModalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-neutral-900/30 transition-opacity"
            @click="deleteModalOpen = false"
        ></div>

        {{-- Modal Dialog --}}
        <div class="flex min-h-screen items-center justify-center p-4">
            <div
                x-show="deleteModalOpen"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative w-full max-w-[560px] rounded-xl bg-white p-8 shadow-2xl space-y-6"
                @click.stop
            >
                <div class="space-y-3">
                    <h3 id="modal-title" class="text-lg font-bold tracking-tight leading-[39px] text-neutral-900" x-text="deleteTitle"></h3>
                    <div class="text-base font-semibold leading-[27px] text-neutral-900" x-text="deleteTarget"></div>
                    <div class="text-xs text-neutral-600" x-text="deleteInstansi"></div>
                    <p class="text-base leading-[24px] text-neutral-600">
                        <span x-show="deleteType === 'layanan'">Layanan ini akan dihapus dari instansi dan tidak lagi ditampilkan kepada publik.</span>
                        <span x-show="deleteType === 'kontak'">Kontak ini akan dihapus dari instansi dan tidak lagi ditampilkan kepada publik.</span>
                    </p>
                </div>

                {{-- Warning Box --}}
                <div class="rounded-lg bg-surface p-4 text-xs leading-[19.50px] text-neutral-600">
                    <span x-show="deleteType === 'layanan'">Instansi, kontak, dan layanan lain tidak ikut dihapus.<br/>Tindakan ini tidak dapat dibatalkan.</span>
                    <span x-show="deleteType === 'kontak'">Instansi dan layanan lain tidak ikut dihapus.<br/>Tindakan ini tidak dapat dibatalkan.</span>
                </div>

                {{-- Modal Actions --}}
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-neutral-800 hover:bg-neutral-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                    >
                        Batal
                    </button>
                    <form :action="deleteAction" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="font-medium text-white rounded px-5 py-2.5 text-xs bg-safety-rose text-white hover:bg-safety-alert transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2"
                        >
                            <span x-show="deleteType === 'layanan'">Ya, hapus layanan</span>
                            <span x-show="deleteType === 'kontak'">Ya, hapus kontak</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
