@props(['config', 'label', 'tinggi' => 'h-64'])

{{-- Grafik Chart.js. Angka yang sama selalu tersedia sebagai teks di sekitarnya. --}}
<div x-data="grafik(@js($config))" class="relative {{ $tinggi }} w-full">
    <canvas x-ref="kanvas" role="img" aria-label="{{ $label }}"></canvas>
</div>
