@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi — RuangAman')

@section('content')
<div class="mx-auto max-w-md space-y-6">

    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Atur ulang kata sandi</h1>
        <p class="mt-1.5 text-xs leading-relaxed text-neutral-600">
            Buat kata sandi baru untuk akun Anda. Tautan ini hanya berlaku 60 menit.
        </p>
    </div>

    <x-card>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-input
                name="email"
                type="email"
                label="Email"
                autocomplete="email"
                :value="old('email', $email)"
                :error="$errors->first('email')"
                required
            />

            <x-input
                name="password"
                type="password"
                label="Kata sandi baru"
                helper="Minimal 8 karakter, kombinasi huruf dan angka."
                autocomplete="new-password"
                :error="$errors->first('password')"
                autofocus
                required
            />

            <x-input
                name="password_confirmation"
                type="password"
                label="Ulangi kata sandi baru"
                autocomplete="new-password"
                required
            />

            <x-button type="submit" variant="primary" class="w-full">Simpan kata sandi baru</x-button>
        </form>
    </x-card>

</div>
@endsection
