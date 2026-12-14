<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfilPelaporRequest;
use App\Models\ProfilPelapor;
use Illuminate\Http\RedirectResponse;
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
}
