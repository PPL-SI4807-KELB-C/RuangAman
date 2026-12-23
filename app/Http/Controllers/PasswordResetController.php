<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Lupa Password dan reset kata sandi lewat tautan email (UAT-006).
 *
 * Hanya akun berstatus aktif yang bisa meminta reset. Pesan hasil permintaan selalu sama
 * supaya formulir ini tidak bisa dipakai untuk menebak email yang terdaftar.
 */
class PasswordResetController extends Controller
{
    public function showRequestForm(): View
    {
        return view('auth.forgot-password', ['title' => 'Lupa Kata Sandi - RuangAman']);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            Password::sendResetLink(['email' => $data['email'], 'status' => 'aktif']);
        } catch (TransportExceptionInterface $e) {
            // Dicatat di log saja: menampilkan error di sini akan membocorkan bahwa email ini terdaftar.
            report($e);
        }

        return back()->with(
            'success',
            'Jika email tersebut terdaftar dan aktif, tautan untuk mengatur ulang kata sandi sudah kami kirim. Periksa kotak masuk Anda.'
        );
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'title' => 'Atur Ulang Kata Sandi - RuangAman',
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset(
            ['email' => $data['email'], 'token' => $data['token'], 'status' => 'aktif', 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation')],
            function (User $user, string $password) {
                $user->forceFill(['password_hash' => $password])
                    ->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
        ]);
    }
}
