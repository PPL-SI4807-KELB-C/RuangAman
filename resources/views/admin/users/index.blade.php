@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 space-y-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Manajemen Akun Pengguna</h1>
            <p class="mt-1.5 text-xs text-neutral-600 leading-relaxed max-w-2xl">
                Tambah akun Konselor atau Admin Kasus, ubah peran dan status, serta atur ulang kata sandi. Akun tidak dihapus, cukup dinonaktifkan.
            </p>
        </div>
        <x-button href="{{ route('admin.users.create') }}" variant="primary" size="md" class="shrink-0">
            <span>Tambah Akun</span>
        </x-button>
    </div>

    <x-card>
        <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-5">
                <label for="search" class="sr-only">Cari akun</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama atau email..."
                    class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong placeholder:text-neutral-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900"
                />
            </div>

            <div class="md:col-span-2">
                <label for="role_id" class="sr-only">Filter peran</label>
                <select id="role_id" name="role_id" class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
                    <option value="">Semua Peran</option>
                    @foreach ($opsiPeran as $id => $nama)
                        <option value="{{ $id }}" @selected($selectedRole === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="status" class="sr-only">Filter status</label>
                <select id="status" name="status" class="block w-full rounded bg-white px-3 py-2.5 text-sm text-neutral-900 ring-1 ring-inset ring-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex gap-3 md:col-span-3">
                <x-button type="submit" variant="secondary" size="sm" class="flex-1">Filter</x-button>
                @if ($search !== '' || $selectedRole !== '' || $selectedStatus !== '')
                    <x-button href="{{ route('admin.users.index') }}" variant="ghost" size="sm">Reset</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <div class="overflow-hidden rounded-xl border border-neutral-200/70 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-600">
                <thead class="border-b border-neutral-200 bg-surface text-[11px] uppercase tracking-wider text-neutral-600">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 font-medium">Nama &amp; Email</th>
                        <th scope="col" class="px-6 py-3.5 font-medium">Peran</th>
                        <th scope="col" class="px-6 py-3.5 text-center font-medium">Status</th>
                        <th scope="col" class="px-6 py-3.5 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200/70">
                    @forelse ($akun as $item)
                        <tr class="transition-colors hover:bg-surface/70">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-neutral-900">{{ $item->nama_tampilan }}</p>
                                <p class="mt-0.5 text-[11px] text-neutral-600">{{ $item->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs font-medium text-neutral-900">{{ $item->role?->nama_role ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-center">
                                <x-badge :variant="$item->status === 'aktif' ? 'success' : 'slate'">{{ $item->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</x-badge>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-medium">
                                <a href="{{ route('admin.users.edit', $item) }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-neutral-600">Tidak ada akun yang cocok dengan pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $akun->links() }}
</div>
@endsection
