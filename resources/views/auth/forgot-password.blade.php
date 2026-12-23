@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi — RuangAman')

@section('content')
<div class="mx-auto max-w-md space-y-6">

    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Lupa kata sandi</h1>
        <p class="mt-1.5 text-xs leading-relaxed text-neutral-600">
            Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    <x-card>
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            <x-input
                name="email"
                type="email"
                label="Email"
                placeholder="nama@email.com"
                autocomplete="email"
                :value="old('email')"
                :error="$errors->first('email')"
                autofocus
                required
            />

            <x-button type="submit" variant="primary" class="w-full">Kirim tautan atur ulang</x-button>
        </form>
    </x-card>

    <p class="text-center text-xs leading-relaxed text-neutral-600">
        Belum menerima email? Periksa folder spam, lalu coba lagi setelah 1 menit.
    </p>

    <p class="text-center text-xs text-neutral-600">
        Ingat kata sandi Anda?
        <a href="{{ route('login') }}" class="font-semibold text-neutral-900 hover:underline">Kembali ke halaman masuk</a>
    </p>

</div>
@endsection
