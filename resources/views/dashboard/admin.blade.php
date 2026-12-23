@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full">

    {{-- Hero: identitas peran --}}
    <section class="w-full bg-white pt-14 pb-10 sm:pt-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-8 space-y-3">
                <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">
                    Ruang Admin &middot; Penanganan Kasus
                </p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-neutral-900 tracking-tight leading-[1.15]">
                    Dashboard Admin Kasus
                </h1>
                <p class="mt-3 text-sm text-neutral-600 leading-relaxed max-w-xl">
                    Pantau verifikasi laporan, penugasan konselor, dan persetujuan perubahan status.
                    Anda tidak membuat laporan &mdash; laporan masuk dari Pelapor.
                </p>
            </div>

            <div class="lg:col-span-4 lg:pt-9 flex flex-col items-stretch gap-4 sm:items-start lg:items-end">
                <x-button href="{{ route('admin.penanganan-kasus.index') }}" variant="primary" size="lg" class="w-full sm:w-auto">
                    Kelola penugasan kasus
                </x-button>
                <a href="{{ route('admin.status-kasus.index') }}" class="text-sm font-medium text-neutral-800 hover:text-neutral-900 hover:underline">
                    Kelola master status &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- Statistik & laporan terbaru --}}
    <section class="w-full bg-surface border-t border-neutral-200/70 py-14 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 space-y-12">

            {{-- FR-04: jumlah laporan per status --}}
            <div>
                <div class="flex items-baseline justify-between gap-6">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">Jumlah laporan per status</p>
                    <p class="text-xs text-neutral-600">{{ $totalLaporan }} laporan total</p>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($statusList as $status)
                        <div class="rounded-xl border border-neutral-200/60 bg-white p-6">
                            <x-badge :variant="$status->statusBadgeVariant()">{{ $status->nama_status }}</x-badge>
                            <p class="mt-5 text-3xl font-extrabold tracking-tight text-neutral-900">{{ $status->laporan_kasus_count }}</p>
                            <p class="mt-1 text-xs text-neutral-600">
                                {{ $totalLaporan > 0 ? round($status->laporan_kasus_count / $totalLaporan * 100) : 0 }}% dari seluruh laporan
                            </p>
                        </div>
                    @endforeach
                </div>

                @if (array_sum($grafikStatus['data']['datasets'][0]['data']) > 0)
                <div class="mt-6 rounded-xl border border-neutral-200/60 bg-white p-6">
                    <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">Komposisi status laporan</p>
                    <div class="mt-4">
                        <x-grafik :config="$grafikStatus" label="Grafik donat komposisi laporan menurut status" tinggi="h-72" />
                    </div>
                </div>
                @endif

                @if ($menungguVerifikasi > 0)
                    <p class="mt-4 text-xs leading-relaxed text-neutral-600">
                        {{ $menungguVerifikasi }} laporan menunggu verifikasi Anda.
                        <a href="{{ route('admin.penanganan-kasus.create') }}" class="font-medium text-neutral-800 hover:text-neutral-900 hover:underline">Tugaskan konselor &rarr;</a>
                    </p>
                @endif
            </div>

            {{-- FR-04: grafik aktivitas konseling. Data keempat periode sudah dimuat; tombol
                 mengganti grafik tanpa reload/ubah URL, dan pilihan bertahan setelah refresh pada tab yang sama. --}}
            @php($dataAwal = $dataKonselingPerPeriode[$periodeKonseling])
            <div x-data="grafikPeriode(@js($grafikKonseling), @js($dataKonselingPerPeriode), @js($periodeKonseling))"
                 class="rounded-xl border border-neutral-200/60 bg-white p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-neutral-600" x-text="aktif.judul">{{ $dataAwal['judul'] }}</p>
                        <p class="text-xs text-neutral-600" aria-live="polite" x-text="aktif.ringkasan">{{ $dataAwal['ringkasan'] }}</p>
                    </div>

                    <div role="group" aria-label="Periode grafik aktivitas konseling"
                         class="inline-flex rounded-lg border border-neutral-200/80 bg-neutral-50 p-0.5">
                        @foreach ($daftarPeriodeKonseling as $kunci => $opsi)
                            @php($aktif = $kunci === $periodeKonseling)
                            <button type="button"
                                    x-on:click="pilih(@js($kunci))"
                                    aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                                    x-bind:aria-pressed="periode === @js($kunci) ? 'true' : 'false'"
                                    x-bind:class="{ 'bg-white text-neutral-900 shadow-sm ring-1 ring-neutral-200/80': periode === @js($kunci), 'text-neutral-600 hover:text-neutral-900': periode !== @js($kunci) }"
                                    class="block rounded-md px-3 py-1.5 text-xs font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-1 {{ $aktif ? 'bg-white text-neutral-900 shadow-sm ring-1 ring-neutral-200/80' : 'text-neutral-600 hover:text-neutral-900' }}">
                                {{ $opsi['nama'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="relative mt-6 h-64 w-full">
                    <canvas x-ref="kanvas" role="img" aria-label="{{ $dataAwal['ariaLabel'] }}" x-bind:aria-label="aktif.ariaLabel"></canvas>
                </div>

                <p class="mt-6 border-t border-neutral-300/60 pt-4 text-[11px] leading-relaxed text-neutral-600">
                    Grafik dihitung dari tabel sesi konseling yang terhubung ke jadwal.
                </p>
            </div>

            {{-- FR-04: laporan terbaru --}}
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-neutral-600">Laporan terbaru</p>

                <div class="mt-5 overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-neutral-600">
                            <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                                <tr>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Laporan</th>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Status</th>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Penanganan</th>
                                    <th scope="col" class="px-6 py-3.5 font-medium">Diterima</th>
                                    <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200/70">
                                @forelse ($laporanTerbaru as $laporan)
                                    <tr class="transition-colors hover:bg-surface/70">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-neutral-900">{{ $laporan->judul }}</div>
                                            <p class="mt-0.5 text-[11px] text-neutral-600">
                                                {{ $laporan->kategori_kekerasan }} &bull; Kode {{ $laporan->kode_laporan }}
                                            </p>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <x-badge :variant="$laporan->statusKasus?->statusBadgeVariant() ?? 'slate'">
                                                {{ $laporan->statusKasus?->nama_status ?? 'Tanpa status' }}
                                            </x-badge>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-xs">
                                            {{ $laporan->penangananKasus?->petugas?->nama_tampilan ?? 'Belum ditugaskan' }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                            {{ $laporan->created_at?->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right">
                                            @if ($laporan->penangananKasus)
                                                <a href="{{ route('admin.penanganan-kasus.show', $laporan->penangananKasus) }}" class="text-xs font-medium text-neutral-700 hover:text-neutral-900 hover:underline">
                                                    Lihat penanganan
                                                </a>
                                            @else
                                                <a href="{{ route('admin.penanganan-kasus.create') }}" class="text-xs font-medium text-neutral-700 hover:text-neutral-900 hover:underline">
                                                    Tugaskan konselor
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-xs text-neutral-600">
                                            Belum ada laporan masuk.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </section>

</div>
@endsection
