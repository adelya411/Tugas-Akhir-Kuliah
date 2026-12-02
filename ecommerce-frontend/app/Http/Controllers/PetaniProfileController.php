<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PetaniProfileController extends Controller
{
    private function tokenOrFail()
    {
        return Session::get('backend_token');
    }

    private function ensurePetani(array $user)
    {
        return ($user['jenis_pengguna'] ?? null) === 'Petani';
    }

    private function fetchUser(BackendApi $api, string $token): array
    {
        $profile = $api->getProfile($token);

        // Go kamu response: { data: { ...user } }
        $user = $profile['data'] ?? [];

        // 2) Ambil store petani (kalau belum ada toko, jangan bikin error)
        $store = null;
        try {
            $storeRes = $api->getMyStore($token);
            $store = $storeRes['data'] ?? null;
        } catch (\Throwable $e) {
            $store = null;
        }

                // simpan agar bisa dipakai header/navbar
        Session::put('backend_user', $user);

        return $user;
    }

    public function show(BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) {
            return redirect()->route('login');
        }

        // 1) Ambil data user
        try {
            $profileRes = $api->getProfile($token);
            $user = $profileRes['data'] ?? null;
        } catch (\Throwable $e) {
            Session::forget(['backend_token', 'backend_user']);
            return redirect()->route('login')
                ->withErrors(['login' => 'Session berakhir, silakan login ulang.']);
        }

        // 2) Ambil data toko (khusus petani)
        $store = null;
        try {
            $storeRes = $api->getMyStore($token);
            $store = $storeRes['data'] ?? null;
        } catch (\Throwable $e) {
            // toko belum ada → tidak error
            $store = null;
        }

        // 3) Default toko (untuk tampilan)
        $defaultStore = [
            'nama_toko'       => 'Toko Saya',
            'alamat_toko'     => 'Alamat belum diisi',
            'no_telepon'      => '-',
            'jam_operasional' => 'Senin - Sabtu, 08.00-17.00',
        ];

        return view('petani.profile', compact('user', 'store', 'defaultStore'));
    }

    public function account(BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        $user = $this->fetchUser($api, $token);

        return view('petani.profile', compact('user'));
    }

    public function update(Request $request, BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        $validated = $request->validate([
            'username'      => ['nullable','string','max:50'],
            'nama_lengkap'  => ['nullable','string','max:100'],
            'email'         => ['nullable','email','max:100'],
            'no_telepon'    => ['nullable','string','max:20'],
            'jenis_kelamin' => ['nullable','in:Laki-laki,Perempuan,Lainnya'],
        ]);

        $payload = collect($validated)
            ->map(function ($v) {
                if (is_string($v)) $v = trim($v);
                return $v;
            })
            ->filter(fn($v) => $v !== null && $v !== '')
            ->all();

        try {
            // ✅ kirim update ke Go
            $api->updateProfile($token, $payload);

            // ✅ refresh session user dari Go (biar navbar/sidebar up to date)
            $this->fetchUser($api, $token);

            // ✅ jangan back() -> supaya UI selalu render dari data terbaru Go
            return redirect()
                ->route('petani.profile')
                ->with('status', 'Profil berhasil diperbarui.');
        } catch (\Throwable $e) {
            // ✅ kalau error, kembali dengan input agar radio tetap ke-check
            return back()
                ->withErrors(['profile' => $e->getMessage()])
                ->withInput();
        }
    }

    public function address(BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        $user = $this->fetchUser($api, $token);

        return view('petani.address', compact('user'));
    }

    public function addressEdit(BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        $user = $this->fetchUser($api, $token);

        return view('petani.address_form', compact('user'));
    }

    public function updateAddress(Request $request, BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        $data = $request->validate([
            'alamat' => ['required','string','max:500'],
        ]);

        try {
            $api->updateProfile($token, $data);
            $this->fetchUser($api, $token);

            return redirect()->route('petani.address')->with('status', 'Alamat berhasil diperbarui.');
        } catch (\Throwable $e) {
            return back()->withErrors(['alamat' => $e->getMessage()])->withInput();
        }
    }

    public function password(BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        // optional: refresh user so sidebar/header stays up to date
        $this->fetchUser($api, $token);

        return view('petani.password');
    }

    public function updatePassword(Request $request, BackendApi $api)
    {
        $token = $this->tokenOrFail();
        if (!$token) return redirect()->route('login');

        $data = $request->validate([
            'password' => ['required','string','min:6','confirmed'],
        ]);

        try {
            $api->updateProfile($token, ['password' => $data['password']]);
            return back()->with('status', 'Password berhasil diperbarui.');
        } catch (\Throwable $e) {
            return back()->withErrors(['password' => $e->getMessage()]);
        }
    }
}
