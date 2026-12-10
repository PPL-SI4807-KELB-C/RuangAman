@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div>
        <a href="{{ route('admin.jadwal-konseling.index') }}" class="inline-flex items-center gap-1.5 text-xs text-neutral-600 transition-colors hover:text-neutral-900">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke daftar jadwal</span>
        </a>
        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-neutral-900">Tambah Slot Jadwal Konseling</h1>
        <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed">
            Buka slot jadwal ketersediaan baru untuk sesi konseling online maupun offline.
        </p>
    </div>

    <x-card class="lg:max-w-3xl">
        <form method="POST" action="{{ route('admin.jadwal-konseling.store') }}" class="space-y-6">
            @csrf

            @include('admin.jadwal-konseling._form')

            <div class="flex flex-wrap items-center gap-5 border-t border-neutral-300/60 pt-5">
                <x-button type="submit" variant="primary" size="md" :disabled="empty($konselorOptions)">
                    Simpan Slot Jadwal
                </x-button>
                <x-button href="{{ route('admin.jadwal-konseling.index') }}" variant="ghost" size="md">
                    Batal
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
