<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AkunPenggunaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FR-07: Admin Kasus mengelola akun pengguna (tambah akun Konselor/Pelapor/Admin, ubah peran, status, dan kata sandi).
 * Akun tidak dihapus agar riwayat laporan dan penanganan tetap utuh; cukup dinonaktifkan.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $cari = trim((string) $request->input('search', ''));
        $roleId = (string) $request->input('role_id', '');
        $status = (string) $request->input('status', '');

        $akun = User::query()
            ->with('role:role_id,nama_role')
            ->when($cari !== '', fn ($q) => $q->where(function ($sub) use ($cari) {
                $sub->where('nama_tampilan', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%");
            }))
            ->when($roleId !== '', fn ($q) => $q->where('role_id', (int) $roleId))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('nama_tampilan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'title' => 'Manajemen Akun Pengguna - RuangAman',
            'akun' => $akun,
            'search' => $cari,
            'selectedRole' => $roleId,
            'selectedStatus' => $status,
            'opsiPeran' => AkunPenggunaRequest::opsiPeran(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'title' => 'Tambah Akun Pengguna - RuangAman',
            'akun' => new User(['status' => 'aktif']),
            'opsiPeran' => AkunPenggunaRequest::opsiPeran(),
        ]);
    }

    public function store(AkunPenggunaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $akun = User::query()->create([
            'nama_tampilan' => $data['nama_tampilan'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'status' => $data['status'],
            'password_hash' => $data['password'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$akun->nama_tampilan} berhasil dibuat. Sampaikan kata sandi awal kepada pemiliknya.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'title' => 'Ubah Akun Pengguna - RuangAman',
            'akun' => $user->load('role:role_id,nama_role'),
            'opsiPeran' => AkunPenggunaRequest::opsiPeran(),
            'akunSendiri' => (int) $user->user_id === (int) auth()->id(),
            'punyaProfilKonselor' => $user->konselor()->exists(),
        ]);
    }

    public function update(AkunPenggunaRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->fill([
            'nama_tampilan' => $data['nama_tampilan'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'status' => $data['status'],
        ]);

        if (! empty($data['password'])) {
            $user->password_hash = $data['password'];
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$user->nama_tampilan} berhasil diperbarui.");
    }
}
