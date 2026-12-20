@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full" x-data="{
    deleteModalOpen: false,
    deleteActionUrl: '{{ route('admin.faq.destroy', $faq) }}',
    deletePertanyaan: @js($faq->pertanyaan),
    openDeleteModal() {
        this.deleteModalOpen = true;
    },
    closeDeleteModal() {
        this.deleteModalOpen = false;
    }
}">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10">
        {{-- Back Link --}}
        <div class="mb-5">
            <a href="{{ route('admin.faq.index') }}" class="text-xs text-neutral-600 hover:text-neutral-900 font-normal transition inline-flex items-center gap-1.5">
                <span aria-hidden="true">←</span>
                <span>Kembali ke daftar FAQ</span>
            </a>
        </div>

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">
                    Detail FAQ
                </h1>
                <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-neutral-600">
                    Tinjau isi dan pengaturan publikasi pertanyaan.
                </p>
            </div>
            <div class="flex items-center gap-3 pt-1">
                <a href="{{ route('admin.faq.edit', $faq) }}"
                   class="inline-flex items-center justify-center font-medium whitespace-nowrap rounded px-5 py-2.5 text-xs bg-brand-600 text-white hover:bg-brand-700 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                    Ubah FAQ
                </a>
                <button type="button"
                        @click="openDeleteModal()"
                        class="inline-flex items-center justify-center font-medium rounded px-5 py-2.5 text-xs border border-neutral-300/70 bg-white text-safety-rose hover:bg-red-50 transition duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">
                    Hapus
                </button>
            </div>
        </div>

        {{-- Two Column Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Left Column --}}
            <div class="lg:col-span-8">
                <div>
                    <div class="text-xs font-medium text-neutral-600 tracking-wide uppercase">
                        PERTANYAAN
                    </div>
                    <h2 class="text-lg font-bold tracking-tight text-neutral-900 mt-3 leading-snug">
                        {{ $faq->pertanyaan }}
                    </h2>
                </div>

                <div class="w-full h-px bg-neutral-200 my-8"></div>

                <div>
                    <div class="text-xs font-medium text-neutral-600 tracking-wide uppercase">
                        JAWABAN
                    </div>
                    <div class="text-[18px] font-normal text-neutral-900 mt-3 leading-relaxed whitespace-pre-line">{{ $faq->jawaban }}</div>
                </div>

                <div class="w-full h-px bg-neutral-200 my-8"></div>

                <div class="space-y-3 text-xs text-neutral-600">
                    <div>
                        ID FAQ: FAQ-{{ str_pad((string) $faq->faq_id, 3, '0', STR_PAD_LEFT) }}
                    </div>
                    <div>
                        Terakhir diperbarui: {{ $faq->updated_at ? $faq->updated_at->translatedFormat('d F Y, H.i') . ' WIB' : '—' }}
                    </div>
                </div>
            </div>

            {{-- Right Sidebar --}}
            <div class="lg:col-span-4 lg:pl-4">
                <div class="bg-surface rounded-xl p-6 text-neutral-900">
                    <h3 class="text-lg font-bold tracking-tight leading-snug">
                        Publikasi &amp; urutan
                    </h3>

                    <div class="mt-4">
                        @if($faq->isPublished())
                            <span class="inline-flex items-center px-3 py-1 rounded bg-brand-50 text-brand-700 text-xs font-medium">
                                Dipublikasikan
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded bg-white border border-neutral-200 text-neutral-600 text-xs font-medium">
                                Draf
                            </span>
                        @endif
                    </div>

                    <p class="text-sm text-neutral-600 mt-4 leading-relaxed">
                        @if($faq->isPublished())
                            FAQ ini tampil pada pusat bantuan publik.
                        @else
                            FAQ ini berstatus draf dan hanya terlihat oleh admin.
                        @endif
                    </p>

                    <div class="w-full h-px bg-neutral-200 my-6"></div>

                    <div class="text-xs font-medium text-neutral-600 tracking-wider uppercase">
                        URUTAN TAMPIL
                    </div>
                    <div class="text-lg font-bold tracking-tight text-neutral-900 mt-2">
                        {{ str_pad((string) $faq->urutan, 2, '0', STR_PAD_LEFT) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.faq._delete-modal')
</div>
@endsection
