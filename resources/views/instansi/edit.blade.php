@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="w-full">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10">
        {{-- Back Link --}}
        <div class="mb-5">
            <a href="{{ route('instansi.index') }}" class="text-xs text-neutral-600 hover:text-neutral-900 font-normal transition inline-flex items-center gap-1.5">
                <span aria-hidden="true">←</span>
                <span>Kembali ke daftar instansi</span>
            </a>
        </div>

        {{-- Page Header --}}
        <div class="mb-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">
                Ubah instansi bantuan
            </h1>
            <p class="mt-1.5 max-w-2xl text-xs leading-relaxed text-neutral-600">
                Lengkapi informasi instansi. Kolom bertanda * wajib diisi.
            </p>
        </div>

        {{-- Two Column Content --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8">
                <form action="{{ route('instansi.update', $instansi) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')
                    @include('instansi._form', ['instansi' => $instansi, 'submitLabel' => 'Simpan perubahan'])
                </form>
            </div>

            @include('instansi._sidebar')
        </div>
    </div>
</div>
@endsection
