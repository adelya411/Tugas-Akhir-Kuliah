<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class ForgotController extends Controller
{
    // 1) Form: minta link reset
    public function showForgotPasswordForm()
    {
        return view('forgotpassword');
    }

    // 2) Proses: kirim link reset ke email
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        // Pakai session('status') (default Laravel) biar blade kita langsung tampil
        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    // 3) Form: reset password (dari link email)
    public function showResetPasswordForm(string $token)
    {
        return view('resetpassword', [
            'token' => $token,
            'email' => request('email'),
        ]);
    }

    // 4) Proses: simpan password baru
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:6'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();

                // OPTIONAL:
                // Kalau kamu mau auto-login setelah reset, aktifkan ini:
                // Auth::login($user);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
