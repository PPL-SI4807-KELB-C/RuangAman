{{-- Tautan/tombol aksi di kolom "Aksi" tabel admin (Detail, Ubah, Hapus) agar seragam di semua tabel. --}}
@props([
    'href' => null,
    'variant' => 'default',
    'type' => 'button',
])

@php
$classes = 'rounded-sm text-xs font-medium transition-colors hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2 '
    . ($variant === 'danger' ? 'text-safety-rose hover:text-safety-alert' : 'text-neutral-700 hover:text-neutral-900');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
