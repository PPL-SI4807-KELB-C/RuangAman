<?php

namespace App\Http\Controllers;

use App\Models\ProfilPelapor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Jumlah percobaan login gagal sebelum diblokir sementara (NFR-01). */
    private const BATAS_PERCOBAAN_LOGIN = 5;

    /** Lama blokir sementara setelah batas terlampaui, dalam detik. */
    private const DURASI_BLOKIR_LOGIN_DETIK = 60;

    public function showLogin(): View
    {
        return view('auth.login', ['title' => 'Masuk - RuangAman']);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // NFR-01: batasi percobaan login per kombinasi email dan alamat IP.
        $kunciBatas = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunciBatas, self::BATAS_PERCOBAAN_LOGIN)) {
            $detik = RateLimiter::availableIn($kunciBatas);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$detik} detik.",
            ])->redirectTo(route('login'));
        }

        // Hanya akun berstatus aktif yang boleh masuk (UAT-005).
        if (Auth::attempt($credentials + ['status' => 'aktif'], $request->boolean('remember'))) {
            RateLimiter::clear($kunciBatas);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali.');
        }

        RateLimiter::hit($kunciBatas, self::DURASI_BLOKIR_LOGIN_DETIK);

        // Pesan khusus hanya untuk pemilik akun nonaktif yang kata sandinya benar,
        // supaya status akun orang lain tidak bisa ditebak lewat formulir login.
        $akun = User::query()->where('email', $credentials['email'])->first();
        if ($akun !== null && $akun->status !== 'aktif' && Hash::check($credentials['password'], $akun->password_hash)) {
            return back()->withErrors([
                'email' => 'Akun Anda sedang tidak aktif. Hubungi Admin Kasus untuk mengaktifkannya kembali.',
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi salah.',
        ])->onlyInput('email');
    }

    public function showRegister(): View
    {
        return view('auth.register', ['title' => 'Daftar - RuangAman']);
    }

    public function register(Request $request): RedirectResponse
    {
        // Formulir hanya meminta alias; nama tampilan disamakan bila tidak dikirim (mis. JavaScript nonaktif).
        if (blank($request->input('nama_tampilan'))) {
            $request->merge(['nama_tampilan' => $request->input('alias')]);
        }

        $data = $request->validate([
            'nama_tampilan' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'alias' => ['required', 'string', 'max:100', 'unique:profil_pelapor,alias'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'alias.unique' => 'Alias ini sudah dipakai pelapor lain. Silakan pilih alias lain.',
        ]);

        $rolePelapor = Role::query()->where('nama_role', 'Pelapor')->firstOrFail();

        try {
            $user = DB::transaction(function () use ($data, $rolePelapor) {
                $user = User::query()->create([
                    'role_id' => $rolePelapor->role_id,
                    'nama_tampilan' => $data['nama_tampilan'],
                    'email' => $data['email'],
                    'password_hash' => $data['password'],
                    'status' => 'aktif',
                ]);

                ProfilPelapor::query()->create([
                    'user_id' => $user->user_id,
                    'alias' => $data['alias'],
                    'kontak_opsional' => null,
                    'preferensi_anonim' => true,
                ]);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            // Formulir terkirim dua kali: keduanya lolos validasi, tetapi yang pertama sudah tersimpan.
            return redirect()->route('login')->withInput(['email' => $data['email']])->withErrors([
                'email' => 'Email ini baru saja terdaftar. Jika itu Anda, silakan masuk dengan kata sandi yang baru dibuat.',
            ]);
        }

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Akun berhasil dibuat. Selamat datang di RuangAman.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Anda telah keluar.');
    }
}
