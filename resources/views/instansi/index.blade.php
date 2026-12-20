@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full" x-data="{
    deleteModalOpen: false,
    deleteActionUrl: '',
    deleteInstansiName: '',
    openDeleteModal(actionUrl, name) {
        this.deleteActionUrl = actionUrl;
        this.deleteInstansiName = name;
        this.deleteModalOpen = true;
    },
    closeDeleteModal() {
        this.deleteModalOpen = false;
    }
}">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
        <x-page-header
            eyebrow="Ruang admin / Direktori bantuan"
            title="Manajemen instansi bantuan"
            description="Kelola informasi lembaga yang ditampilkan pada direktori bantuan publik."
        >
            <x-slot:actions>
                <x-button href="{{ route('instansi.create') }}" variant="primary">+ &nbsp;Tambah instansi</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Filter & Pencarian (pola sama dengan tabel admin lain) --}}
        <x-card>
            <form method="GET" action="{{ route('instansi.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <x-search-input
                    class="md:col-span-6"
                    name="search"
                    :value="$search"
                    label="Cari nama atau alamat instansi"
                    placeholder="Cari nama atau alamat instansi…"
                />

                <div class="md:col-span-3">
                    <label for="status" class="sr-only">Filter status instansi</label>
                    <select id="status" name="status" onchange="this.form.submit()"
                            class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
                        <option value="">Status: Semua</option>
                        <option value="aktif" @selected($statusFilter === 'aktif')>Status: Aktif</option>
                        <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Status: Nonaktif</option>
                    </select>
                </div>

                <div class="flex gap-3 md:col-span-3">
                    <x-button type="submit" variant="secondary" size="sm" class="flex-1">Filter</x-button>
                    <x-button href="{{ route('instansi.publik') }}" variant="secondary" size="sm" class="flex-1 whitespace-nowrap">Lihat direktori publik</x-button>
                </div>
            </form>
        </x-card>

        <div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3">
                <span class="text-sm font-semibold text-neutral-900">Daftar instansi</span>
                <span class="text-xs text-neutral-600">
                    {{ $totalCount }} instansi &nbsp;·&nbsp; {{ $aktifCount }} aktif &nbsp;·&nbsp; {{ $nonaktifCount }} nonaktif
                </span>
            </div>

            {{-- Table --}}
            <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-neutral-600">
                        <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[28%]">
                                    NAMA INSTANSI
                                </th>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[32%]">
                                    ALAMAT
                                </th>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[14%]">
                                    SITUS WEB
                                </th>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[12%]">
                                    STATUS
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-right font-medium w-[14%]">
                                    AKSI
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200/70">
                            @forelse($instansis as $instansi)
                                <tr class="transition-colors hover:bg-surface/70">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('instansi.show', $instansi) }}" class="font-semibold text-neutral-900 hover:text-brand-700">
                                            {{ $instansi->nama_instansi }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-neutral-600">
                                        {{ $instansi->alamat }}
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        @if($instansi->website)
                                            <a href="{{ $instansi->website }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-medium text-neutral-800 hover:text-neutral-900 hover:underline">
                                                <span>Tersedia</span>
                                                <span class="sr-only">(tab baru)</span>
                                            </a>
                                        @else
                                            <span class="text-neutral-600">—</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if($instansi->status === 'aktif')
                                            <x-badge variant="success">Aktif</x-badge>
                                        @else
                                            <x-badge variant="slate">Nonaktif</x-badge>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-4">
                                            <x-table-action href="{{ route('instansi.show', $instansi) }}">Detail</x-table-action>
                                            <x-table-action href="{{ route('instansi.edit', $instansi) }}">Ubah</x-table-action>
                                            <x-table-action variant="danger"
                                                x-on:click="openDeleteModal({{ Js::from(route('instansi.destroy', $instansi)) }}, {{ Js::from($instansi->nama_instansi) }})">
                                                Hapus
                                            </x-table-action>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-xs text-neutral-600">
                                        Tidak ada instansi yang sesuai dengan kriteria pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Table Footer Info --}}
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between text-xs text-neutral-600 gap-2">
                <div>
                    Menampilkan {{ $instansis->count() > 0 ? '1–' . $instansis->count() : '0' }} dari {{ $totalCount }} instansi
                </div>
                <div>
                    Data contoh · Nama, alamat, dan situs bersifat fiktif.
                </div>
            </div>
        </div>
    </div>

    @include('instansi._delete-modal')
</div>
@endsection
