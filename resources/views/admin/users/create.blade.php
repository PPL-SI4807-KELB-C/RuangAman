@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div>
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-xs text-neutral-600 transition-colors hover:text-neutral-900">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke daftar</span>
        </a>
        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-neutral-900">Tambah Akun Pengguna</h1>
        <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed">
            Buat akun untuk Konselor, Pelapor, atau Admin Kasus. Setelah akun Konselor dibuat, lengkapi profilnya di menu Data Konselor.
        </p>
    </div>

    <x-card class="lg:max-w-3xl">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
            @csrf

            @include('admin.users._form')

            <div class="flex flex-wrap items-center gap-5 border-t border-neutral-300/60 pt-5">
                <x-button type="submit" variant="primary" size="md">Simpan Akun</x-button>
                <x-button href="{{ route('admin.users.index') }}" variant="ghost" size="md">Batal</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
