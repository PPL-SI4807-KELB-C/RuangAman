@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
    <x-page-header
        eyebrow="Tata Kelola Konten"
        title="Moderasi Feedback Artikel"
        description="Tinjau feedback Pelapor dan setujui, tolak, atau hapus sebelum ditampilkan pada halaman publik artikel."
    />

    <x-card>
        <form method="GET" action="{{ route('admin.feedback-artikel.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label for="search" class="sr-only">Cari feedback</label>
                <input type="text" id="search" name="search" value="{{ $search }}" placeholder="Cari isi, artikel, atau alias..." class="block w-full rounded-lg border border-line-strong px-3 py-2.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900" />
            </div>
            <div class="md:col-span-3">
                <label for="artikel_id" class="sr-only">Filter artikel</label>
                <select id="artikel_id" name="artikel_id" class="block w-full rounded-lg border border-line-strong bg-white px-3 py-2.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
                    <option value="">Semua Artikel</option>
                    @foreach ($artikelOptions as $id => $label)
                        <option value="{{ $id }}" @selected($selectedArtikel === (int) $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="status" class="sr-only">Filter status</label>
                <select id="status" name="status" class="block w-full rounded-lg border border-line-strong bg-white px-3 py-2.5 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
                    <option value="">Semua Status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 md:col-span-3">
                <x-button type="submit" variant="secondary" size="md" class="flex-1">Terapkan Filter</x-button>
                @if ($search !== '' || $selectedStatus !== '' || $selectedArtikel > 0)
                    <x-button href="{{ route('admin.feedback-artikel.index') }}" variant="ghost" size="md">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    @if ($errors->has('feedback_ids') || $errors->has('feedback_ids.*') || $errors->has('aksi'))
        <x-alert variant="danger">
            {{ $errors->first('feedback_ids') ?: ($errors->first('feedback_ids.*') ?: $errors->first('aksi')) }}
        </x-alert>
    @endif

    <form
        method="POST"
        action="{{ route('admin.feedback-artikel.bulk') }}"
        x-data="{
            selectedIds: @js(collect(old('feedback_ids', []))->map(fn ($id) => (int) $id)->values()),
            pageIds: @js($feedbackList->pluck('feedback_id')->map(fn ($id) => (int) $id)->values()),
            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every((id) => this.selectedIds.includes(id));
            },
            toggleAll(checked) {
                this.selectedIds = checked ? [...this.pageIds] : [];
            },
            clearSelection() {
                this.selectedIds = [];
            }
        }"
        class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white"
    >
        @csrf
        @if ($search !== '')
            <input type="hidden" name="search" value="{{ $search }}">
        @endif
        @if ($selectedStatus !== '')
            <input type="hidden" name="status" value="{{ $selectedStatus }}">
        @endif
        @if ($selectedArtikel > 0)
            <input type="hidden" name="artikel_id" value="{{ $selectedArtikel }}">
        @endif

        <div class="flex flex-col gap-3 border-b border-neutral-200/70 bg-surface/70 px-6 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3 text-xs text-neutral-700">
                <span x-show="selectedIds.length === 0">Centang feedback pada tabel untuk melakukan moderasi massal.</span>
                <span x-show="selectedIds.length > 0" x-cloak>
                    <strong class="font-semibold text-neutral-900" x-text="selectedIds.length"></strong> feedback dipilih
                </span>
                <button
                    type="button"
                    x-show="selectedIds.length > 0"
                    x-cloak
                    @click="clearSelection()"
                    class="font-medium text-neutral-600 underline hover:text-neutral-900"
                >
                    Batalkan pilihan
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="submit"
                    name="aksi"
                    value="setujui"
                    :disabled="selectedIds.length === 0"
                    class="inline-flex items-center justify-center rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 transition hover:bg-brand-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Setujui Terpilih
                </button>
                <button
                    type="submit"
                    name="aksi"
                    value="tolak"
                    :disabled="selectedIds.length === 0"
                    class="inline-flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 transition hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Tolak Terpilih
                </button>
                <button
                    type="submit"
                    name="aksi"
                    value="hapus"
                    :disabled="selectedIds.length === 0"
                    @click="if (!confirm('Hapus permanen ' + selectedIds.length + ' feedback yang dipilih? Tindakan ini tidak dapat dibatalkan.')) $event.preventDefault()"
                    class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-safety-rose transition hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Hapus Terpilih
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-600">
                <thead class="border-b border-neutral-200/70 bg-surface text-xs uppercase tracking-wider text-neutral-600">
                    <tr>
                        <th scope="col" class="w-10 px-6 py-3.5">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                :disabled="pageIds.length === 0"
                                @change="toggleAll($event.target.checked)"
                                aria-label="Pilih semua feedback di halaman ini"
                                class="h-4 w-4 rounded border-line-strong text-neutral-900 focus:ring-2 focus:ring-neutral-900"
                            />
                        </th>
                        <th scope="col" class="px-6 py-3.5">Artikel</th>
                        <th scope="col" class="px-6 py-3.5">Pengirim</th>
                        <th scope="col" class="px-6 py-3.5">Feedback</th>
                        <th scope="col" class="px-6 py-3.5">Status</th>
                        <th scope="col" class="px-6 py-3.5">Tanggal</th>
                        <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70">
                    @forelse ($feedbackList as $feedback)
                        <tr class="transition hover:bg-neutral-50" :class="selectedIds.includes({{ $feedback->feedback_id }}) ? 'bg-brand-50/40' : ''">
                            <td class="px-6 py-4">
                                <input
                                    type="checkbox"
                                    name="feedback_ids[]"
                                    value="{{ $feedback->feedback_id }}"
                                    x-model.number="selectedIds"
                                    aria-label="Pilih feedback dari {{ $feedback->namaPengirimAman() }}"
                                    class="h-4 w-4 rounded border-line-strong text-neutral-900 focus:ring-2 focus:ring-neutral-900"
                                />
                            </td>
                            <td class="max-w-xs px-6 py-4 font-medium text-neutral-900">{{ $feedback->artikel?->judul ?? 'Artikel tidak tersedia' }}</td>
                            <td class="whitespace-nowrap px-6 py-4">{{ $feedback->namaPengirimAman() }}</td>
                            <td class="max-w-md px-6 py-4">
                                <p class="line-clamp-3 whitespace-pre-line text-sm leading-relaxed">{{ $feedback->isi_feedback }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <x-badge :variant="$feedback->statusBadgeVariant()">{{ $feedback->statusLabel() }}</x-badge>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs">{{ $feedback->created_at?->translatedFormat('d M Y, H:i') }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-4">
                                    <a href="{{ route('admin.feedback-artikel.show', $feedback) }}" class="rounded-sm text-xs font-medium text-neutral-700 transition-colors hover:text-neutral-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">Tinjau</a>
                                    <button type="button" @click="$dispatch('open-confirm-modal', {{ Js::from([
                                        'title' => 'Hapus Feedback Artikel',
                                        'message' => 'Hapus feedback yang melanggar ini secara permanen? Tindakan ini tidak dapat dibatalkan.',
                                        'action' => route('admin.feedback-artikel.destroy', $feedback),
                                        'method' => 'DELETE',
                                        'confirmText' => 'Ya, Hapus Feedback',
                                        'confirmVariant' => 'danger',
                                    ]) }})" class="rounded-sm text-xs font-medium text-safety-rose transition-colors hover:text-safety-alert hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-sm text-neutral-600">Belum ada feedback yang sesuai dengan pencarian atau filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($feedbackList->hasPages())
            <div class="border-t border-neutral-200/70 bg-surface px-6 py-4">{{ $feedbackList->links() }}</div>
        @endif
    </form>
</div>
@endsection
