<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PetaniStoreController extends Controller
{
    private function tokenOrRedirect()
    {
        $token = Session::get('backend_token');
        return $token ?: null;
    }

    public function show(BackendApi $api)
    {
        $token = $this->tokenOrRedirect();
        if (!$token) return redirect()->route('login');

        // Ambil user profile
        try {
            $profileRes = $api->getProfile($token);
            $user = $profileRes['data'] ?? $profileRes ?? [];
        } catch (\Throwable $e) {
            $user = [];
        }

        // Ambil store saya (kalau belum ada, backend biasanya error/404)
        $store = null;
        try {
            $storeRes = $api->getMyStore($token);
            $store = $storeRes['data'] ?? $storeRes ?? null;
        } catch (\Throwable $e) {
            // biarkan null → di view kamu akan jadi "Default"
            $store = null;
        }

        // Ambil produk milik petani untuk ditampilkan langsung di Toko Saya
        $userId = $user['id'] ?? $user['ID'] ?? session('backend_user.id');
        $products = [];
        if ($userId) {
            $products = \App\Models\Product::where('user_id', $userId)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->get();

            $productIds = $products->pluck('id')->toArray();
            if (!empty($productIds)) {
                $eligibilities = \Illuminate\Support\Facades\DB::table('product_eligibilities')
                    ->whereIn('product_id', $productIds)
                    ->get()
                    ->keyBy('product_id');

                foreach ($products as $p) {
                    if (isset($eligibilities[$p->id])) {
                        $p->cf = $eligibilities[$p->id]->cf;
                        $p->kategori_cf = $eligibilities[$p->id]->kategori;
                        $p->verified_at = $eligibilities[$p->id]->verified_at;
                        $p->verified_action = $eligibilities[$p->id]->verified_action;
                    } else {
                        $p->cf = null;
                        $p->kategori_cf = 'Perlu pengecekan lebih lanjut';
                        $p->verified_at = null;
                        $p->verified_action = null;
                    }
                }
            }
        }

        return view('petani.store', compact('store', 'user', 'products'));
    }

    public function edit(BackendApi $api)
    {
        $token = $this->tokenOrRedirect();
        if (!$token) return redirect()->route('login');

        $store = null;
        try {
            $storeRes = $api->getMyStore($token);
            $store = $storeRes['data'] ?? $storeRes ?? null;
        } catch (\Throwable $e) {
            $store = null;
        }

        return view('petani.store_edit', compact('store'));
    }

    public function update(Request $request, BackendApi $api)
    {
        $token = $this->tokenOrRedirect();
        if (!$token) return redirect()->route('login');

        $validated = $request->validate([
            'nama_toko'        => ['required', 'string', 'max:120'],
            'jam_operasional'  => ['required', 'string', 'max:120'],
            // tambahkan field lain kalau ada (misal deskripsi, foto_toko, dll)
        ]);

        // cek apakah store sudah ada
        $store = null;
        try {
            $storeRes = $api->getMyStore($token);
            $store = $storeRes['data'] ?? $storeRes ?? null;
        } catch (\Throwable $e) {
            $store = null;
        }

        try {
            if ($store) {
                $api->updateMyStore($token, $validated);
                return redirect()->route('petani.store')->with('status', 'Toko berhasil diperbarui.');
            }

            $api->createMyStore($token, $validated);
            return redirect()->route('petani.store')->with('status', 'Toko berhasil dibuat.');
        } catch (\Throwable $e) {
            return back()->withErrors(['store' => $e->getMessage()])->withInput();
        }
    }
}
