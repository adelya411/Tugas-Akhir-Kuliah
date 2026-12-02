<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('login');
    }

    public function showRegister()
    {
        return view('register');
    }

    public function login(Request $request, BackendApi $api)
    {
        $data = $request->validate([
            'username' => ['required','string'],
            'password' => ['required','string'],
        ]);

        try {
            $res = $api->login($data['username'], $data['password']);
            $token = $res['token'] ?? null;
            if (!$token) {
                return back()->withErrors(['username' => 'Token tidak ditemukan dari backend.'])->withInput();
            }

            Session::put('backend_token', $token);

            $profile = $api->getProfile($token);
            $user = $profile['data'] ?? null;

            if (!$user) {
            // kalau backend tidak mengembalikan data user, paksa logout token
            Session::forget(['backend_token', 'backend_user']);

            return back()
                ->withErrors(['username' => 'Profil tidak ditemukan dari backend.'])
                ->withInput();
            }

            // simpan user untuk UI
            Session::put('backend_user', $user);

           // 4) Arahkan sesuai role
            $role = $user['jenis_pengguna'] ?? null;

            if ($role === 'Petani') {
                return redirect()->route('petani.profile');
            }

            // default: Pelanggan
            return redirect()->route('profile.account');

        } catch (\Throwable $e) {
            return back()
                ->withErrors(['username' => $e->getMessage()])
                ->withInput();
        }
    }

    public function showAdminLogin()
    {
        return view('admin.login');
    }

    public function loginAdmin(Request $request, BackendApi $api)
    {
        $data = $request->validate([
            'username' => ['required','string'],
            'password' => ['required','string'],
        ]);

        try {
            $res = $api->loginAdmin($data['username'], $data['password']);

            $token = $res['token'] ?? null;
            if (!$token) {
                return back()->withErrors(['username' => 'Token admin tidak ditemukan.'])->withInput();
            }

            Session::put('backend_token', $token);

            // paksa set role admin di session (karena /auth/profile tidak berlaku untuk admin login)
            Session::put('backend_user', [
                'username' => $data['username'],
                'jenis_pengguna' => 'Admin',
            ]);

            return redirect()->route('admin.dashboard');

        } catch (\Throwable $e) {
            return back()->withErrors(['username' => $e->getMessage()])->withInput();
        }
    }


    public function register(Request $request, BackendApi $api)
    {
        $data = $request->validate([
            'nama_lengkap'   => ['required','string','max:100'],
            'username'       => ['required','string','max:50'],
            'email'          => ['required','email','max:100'],
            'password'       => ['required','string','min:6'],
            'jenis_pengguna' => ['required','in:Petani,Pelanggan'],
            'no_telepon'     => ['required','string','max:20'],
            'alamat'         => ['required','string'],
        ]);

        try {
            $api->register($data);

            // auto-login after register
            $res = $api->login($data['username'], $data['password']);
            $token = $res['token'] ?? null;
            if ($token) {
                Session::put('backend_token', $token);
                $user = null;
                try {
                    $profile = $api->getProfile($token);
                    $user = $profile['data'] ?? null;
                    Session::put('backend_user', $user);
                } catch (\Throwable $e) {}

                // Arahkan sesuai role yang didaftarkan
                $role = $user['jenis_pengguna'] ?? $data['jenis_pengguna'] ?? null;
                if ($role === 'Petani') {
                    return redirect()->route('petani.profile');
                }

                return redirect()->route('profile.account');
            }

            return redirect()->route('login.show')->with('status', 'Registrasi berhasil. Silakan login.');
        } catch (\Throwable $e) {
            return back()->withErrors(['username' => $e->getMessage()])->withInput();
        }
    }

    public function logout(Request $request)
    {
        Session::forget('backend_token');
        Session::forget('backend_user');

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }
}
