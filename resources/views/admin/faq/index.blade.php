@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full" x-data="{
    deleteModalOpen: false,
    deleteActionUrl: '',
    deletePertanyaan: '',
    openDeleteModal(actionUrl, pertanyaan) {
        this.deleteActionUrl = actionUrl;
        this.deletePertanyaan = pertanyaan;
        this.deleteModalOpen = true;
    },
    closeDeleteModal() {
        this.deleteModalOpen = false;
    }
}">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
        <x-page-header
            eyebrow="Ruang admin / FAQ & pusat bantuan"
            title="Manajemen FAQ / Pusat Bantuan"
            description="Kelola jawaban, publikasi, dan urutan pertanyaan yang ditampilkan kepada publik."
        >
            <x-slot:actions>
                <x-button href="{{ route('admin.faq.create') }}" variant="primary">+ &nbsp;Tambah FAQ</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Filter & Pencarian (pola sama dengan tabel admin lain) --}}
        <x-card>
            <form method="GET" action="{{ route('admin.faq.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <x-search-input
                    class="md:col-span-6"
                    name="search"
                    :value="$search"
                    label="Cari pertanyaan atau jawaban"
                    placeholder="Cari pertanyaan atau jawaban…"
                />

                <div class="md:col-span-3">
                    <label for="status" class="sr-only">Filter status publikasi FAQ</label>
                    <select id="status" name="status" onchange="this.form.submit()"
                            class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
                        <option value="">Status: Semua</option>
                        <option value="published" @selected($statusFilter === 'published')>Status: Dipublikasikan</option>
                        <option value="draft" @selected($statusFilter === 'draft')>Status: Draf</option>
                    </select>
                </div>

                <div class="flex gap-3 md:col-span-3">
                    <x-button type="submit" variant="secondary" size="sm" class="flex-1">Filter</x-button>
                    <x-button href="{{ route('faq.index') }}" variant="secondary" size="sm" class="flex-1 whitespace-nowrap">Lihat pusat bantuan</x-button>
                </div>
            </form>
        </x-card>

        <div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3">
                <span class="text-sm font-semibold text-neutral-900">Daftar FAQ</span>
                <span class="text-xs text-neutral-600">
                    {{ $totalCount }} FAQ &nbsp;·&nbsp; {{ $publishedCount }} dipublikasikan &nbsp;·&nbsp; {{ $draftCount }} draf
                </span>
            </div>

            {{-- Table --}}
            <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-neutral-600">
                        <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[8%]">
                                    URUTAN
                                </th>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[44%]">
                                    PERTANYAAN
                                </th>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[15%]">
                                    PUBLIKASI
                                </th>
                                <th scope="col" class="px-6 py-3.5 font-medium w-[13%]">
                                    DIPERBARUI
                                </th>
                                <th scope="col" class="px-6 py-3.5 text-right font-medium w-[20%]">
                                    AKSI
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200/70">
                            @forelse($faqs as $faq)
                                <tr class="transition-colors hover:bg-surface/70">
                                    <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                        {{ str_pad((string) $faq->urutan, 2, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.faq.show', $faq) }}" class="font-semibold text-neutral-900 hover:text-brand-700">
                                            {{ $faq->pertanyaan }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if($faq->isPublished())
                                            <x-badge variant="success">Dipublikasikan</x-badge>
                                        @else
                                            <x-badge variant="slate">Draf</x-badge>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                        {{ $faq->updated_at ? $faq->updated_at->translatedFormat('d M Y') : '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-4">
                                            <x-table-action href="{{ route('admin.faq.show', $faq) }}">Detail</x-table-action>
                                            <x-table-action href="{{ route('admin.faq.edit', $faq) }}">Ubah</x-table-action>
                                            <x-table-action variant="danger"
                                                x-on:click="openDeleteModal({{ Js::from(route('admin.faq.destroy', $faq)) }}, {{ Js::from($faq->pertanyaan) }})">
                                                Hapus
                                            </x-table-action>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-xs text-neutral-600">
                                        Belum ada FAQ yang sesuai dengan pencarian atau filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Table Footer Info --}}
            <div class="mt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between text-xs text-neutral-600 gap-2">
                <div>
                    Menampilkan {{ $faqs->count() > 0 ? '1–' . $faqs->count() : '0' }} dari {{ $totalCount }} FAQ
                </div>
                <div>
                    Diurutkan berdasarkan urutan tampil, dari angka terkecil.
                </div>
            </div>

            {{-- Info Note Banner --}}
            <div class="mt-4 bg-surface rounded-lg px-4 py-3 text-xs text-neutral-600">
                Hanya FAQ berstatus Dipublikasikan yang ditampilkan pada pusat bantuan publik.
            </div>
        </div>
    </div>

    @include('admin.faq._delete-modal')
</div>
@endsection
