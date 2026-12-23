@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div>
        <a href="{{ route('sesi-konseling.index') }}" class="inline-flex items-center gap-1.5 text-xs text-neutral-600 transition-colors hover:text-neutral-900">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke daftar sesi</span>
        </a>
        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-neutral-900">Catat Sesi Konseling</h1>
        <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed">
            Dokumentasikan pelaksanaan sesi konseling beserta rekomendasi hasil tindak lanjut.
        </p>
    </div>

    <x-card class="lg:max-w-3xl">
        <form method="POST" action="{{ route('sesi-konseling.store') }}" class="space-y-6">
            @csrf

            @include('sesi-konseling._form')

            <div class="flex flex-wrap items-center gap-5 border-t border-neutral-300/60 pt-5">
                <x-button type="submit" variant="primary" size="md" :disabled="empty($laporanOptions)">
                    Simpan Catatan Sesi
                </x-button>
                <x-button href="{{ route('sesi-konseling.index') }}" variant="ghost" size="md">
                    Batal
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
