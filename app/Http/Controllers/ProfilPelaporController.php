<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfilPelaporRequest;
use App\Models\ProfilPelapor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfilPelaporController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        $profil = ProfilPelapor::firstOrCreate(
            ['user_id' => $user->user_id],
            [
                // Alias wajib unik; pakai alias bawaan bila nama tampilan sudah dipakai pelapor lain.
                'alias' => ProfilPelapor::where('alias', $user->nama_tampilan)->exists()
                    ? ProfilPelapor::buatAliasBawaan()
                    : $user->nama_tampilan,
                'kontak_opsional' => null,
                'preferensi_anonim' => true,
            ]
        );

        return view('pelapor.profil.edit', compact('user', 'profil'));
    }

    public function update(UpdateProfilPelaporRequest $request)
    {
        $user = Auth::user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated, $request) {
            ProfilPelapor::updateOrCreate(
                ['user_id' => $user->user_id],
                [
                    'alias' => $validated['alias'],
                    'kontak_opsional' => $validated['kontak_opsional'] ?? null,
                    'preferensi_anonim' => $request->boolean('preferensi_anonim'),
                ]
            );

            $user->update([
                'nama_tampilan' => $validated['alias'],
            ]);
        });

        return redirect()
            ->route('profil-pelapor.edit')
            ->with('success', 'Profil alias dan preferensi mode anonim berhasil disimpan.');
    }

    /**
     * Mengembalikan alias ke nilai bawaan "Pelapor-XXXX".
     * Kontak opsional dan preferensi anonim tidak berubah.
     */
    public function resetAlias(): RedirectResponse
    {
        $user = Auth::user();
        $alias = ProfilPelapor::buatAliasBawaan();

        DB::transaction(function () use ($user, $alias) {
            ProfilPelapor::updateOrCreate(
                ['user_id' => $user->user_id],
                ['alias' => $alias]
            );

            $user->update(['nama_tampilan' => $alias]);
        });

        return redirect()
            ->route('profil-pelapor.edit')
            ->with('success', "Alias berhasil direset menjadi {$alias}.");
    }

    /**
     * Menghapus akun pelapor (UAT-021).
     *
     * Laporan tidak ikut terhapus karena masih dibutuhkan untuk penanganan kasus.
     * Semua laporan diubah menjadi anonim, lalu akun dihapus: profil alias,
     * notifikasi, dan data pribadi lain ikut terhapus (cascade), sedangkan
     * laporan_kasus.user_id dan log_penanganan.user_id menjadi NULL.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['bail', 'required', 'string', 'current_password'],
        ], [
            'password.required' => 'Masukkan kata sandi untuk menghapus akun.',
            'password.current_password' => 'Kata sandi salah.',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user) {
            // Query builder dipakai agar laporan yang sudah dihapus lunak ikut dianonimkan.
            DB::table('laporan_kasus')
                ->where('user_id', $user->user_id)
                ->update(['mode_anonim' => true]);

            $user->delete();
        });

        // Putuskan sesi akun ini di perangkat lain.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->user_id)
                ->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Akun Anda sudah dihapus. Laporan yang pernah Anda kirim tetap tersimpan sebagai laporan anonim.');
    }
}
