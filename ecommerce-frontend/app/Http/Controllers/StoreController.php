<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Services\BackendApi;

class StoreController extends Controller
{
    public function show($id)
    {
        $store = [
            'id' => $id,
            'name' => 'ABANG SAYUR',
            'active' => 'Aktif 4 jam yang lalu',
            'location_1' => 'Canduang',
            'location_2' => 'Canduang Koto Laweh',
            'followers' => '193 jt Pengikut',
            'rating' => 4.9,
            'avatar' => asset('pictures/Logo.png'),
        ];

        $products = collect(range(1, 12))->map(function ($i) use ($id) {
            return [
                'id' => $i,
                'store_id' => $id,
                'name' => 'Bawang Merah Jumbo 1kg',
                'price' => 15000,
                'rating' => 4.9,
                'sold' => '10rb+ terjual',
                'img' => asset('pictures/bawang.png'),
            ];
        });

        return view('store.show', compact('store', 'products'));
    }

    public function update(Request $request, BackendApi $api)
    {
        [$token, $redirect] = $this->tokenOrRedirect();
        if ($redirect) return $redirect;

        $validated = $request->validate([
            'nama_toko'       => ['required','string','max:120'],
            'jam_operasional' => ['required','string','max:100'],

            // user fields
            // 'alamat'          => ['required','string','max:500'],
            // 'no_telepon'      => ['required','string','max:30'],
        ]);

        try {
            // 1) update store (nama + jam)
            $storePayload = [
                'nama_toko'       => trim($validated['nama_toko']),
                'jam_operasional' => trim($validated['jam_operasional']),
            ];

            // cek store exist
            $store = null;
            try {
                $res = $api->getMyStore($token);
                $store = $res['data'] ?? null;
            } catch (\Throwable $e) {}

            if (!$store) {
                $api->createMyStore($token, $storePayload); // POST /stores/me
            } else {
                $api->updateMyStore($token, $storePayload); // PUT/POST tergantung backend
            }

            // // 2) update user (alamat + no telepon)
            // $api->updateProfile($token, [
            //     'alamat'     => trim($validated['alamat']),
            //     'no_telepon' => trim($validated['no_telepon']),
            // ]);

            return redirect()->route('petani.store')
                ->with('status', 'Data toko berhasil diperbarui.');
        } catch (\Throwable $e) {
            return back()->withErrors(['store' => $e->getMessage()])->withInput();
        }
    }

}
