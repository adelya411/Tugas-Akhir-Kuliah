<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PetaniProductController extends Controller
{
    private function tokenOrFail(): ?string
    {
        $token = Session::get('backend_token');
        return $token ?: null;
    }

    /** GET /petani/produk -> redirect ke Toko Saya */
    public function index()
    {
        return redirect()->route('petani.store');
    }

    /** GET /petani/produk/tambah */
    public function create()
    {
        return view('petani.products.create');
    }

    /** POST /petani/produk  -> create product, lalu redirect ke quality form */
    public function store(Request $request, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        $validated = $request->validate([
            'nama'        => ['required','string','max:120'],
            'deskripsi'   => ['required','string'],
            'kategori'    => ['required','string','max:50'],
            'harga'       => ['required','numeric','min:0'],
            'stok'        => ['required','integer','min:0'],
            'foto_produk' => ['required','image','max:2048'],
        ]);

        try {
            // 1) CREATE PRODUCT ke Go
            $res = $api->createMyProduct($token, $validated, $request->file('foto_produk'));

            // 2) Ambil ID produk dari response Go
            // sesuaikan fallback karena response Go bisa beda format
            $productId =
                $res['data']['id'] ??
                $res['data']['ID'] ??     // kalau GORM pakai ID kapital
                $res['id'] ??
                null;

            if (!$productId) {
                return back()->withErrors(['product' => 'Produk dibuat, tapi ID produk tidak ditemukan dari response backend.'])->withInput();
            }

            // Pastikan produk baru berstatus 'Perlu pengecekan lebih lanjut' dan menunggu verifikasi admin (belum diklik)
            \DB::table('product_eligibilities')->updateOrInsert(
                ['product_id' => $productId],
                [
                    'cf'              => 0.0,
                    'kategori'        => 'Perlu pengecekan lebih lanjut',
                    'verified_at'     => null,
                    'verified_action' => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]
            );

            return redirect()
                ->route('petani.store')
                ->with('status', 'Produk berhasil disimpan dan menunggu verifikasi admin (Perlu pengecekan lebih lanjut).');
        } catch (\Throwable $e) {
            return back()->withErrors(['product' => $e->getMessage()])->withInput();
        }
    }

    /** GET /petani/produk/{id}/kualitas */
    // public function qualityForm($id)
    // {
    //     return view('petani.products.quality', [
    //         'productId' => $id
    //     ]);
    // }

    public function saveQuality($id, Request $request, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        $validated = $request->validate([
            'warna'            => ['required','string'],
            'tekstur'          => ['required','string'],
            'aroma'            => ['required','string'],
            'ukuran'           => ['required','string'],
            'kerusakan'        => ['required','string'],
            'umur_simpan'      => ['required','string'],
        ]);

        try {
            $api->updateProductQuality($token, $id, $validated);

            return redirect()
                ->route('petani.store')
                ->with('status', 'Kualitas produk berhasil disimpan.');
        } catch (\Throwable $e) {
            return back()->withErrors(['quality' => $e->getMessage()])->withInput();
        }
    }
    /** GET /petani/produk/{id}/edit */
    public function edit(int $id, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        try {
            $res = $api->getPetaniProduct($token, $id);

            // normalisasi response
            $product = $res['data'] ?? $res ?? null;

            if (!$product) {
                return redirect()
                    ->route('petani.product.quality')
                    ->withErrors(['product' => 'Tidak layak Jual']);
            }
              // ✅ kalau backend kirim object, ubah jadi array
            if (is_object($product)) $product = (array) $product;

            // ✅ normalisasi id supaya view tidak error
            $product['id'] = $product['id'] ?? $product['ID'] ?? $product['product_id'] ?? $id;

            // ✅ normalisasi foto juga (opsional)
            $product['image'] = $product['image']
                ?? $product['foto_produk']
                ?? $product['foto']
                ?? $product['thumbnail']
                ?? null;
        } catch (\Throwable $e) {
            return redirect()
                ->route('petani.products.quality')
                ->withErrors(['product' => $e->getMessage()]);
        }

        return view('petani.products.edit', compact('product'));
    }

   /** PUT /petani/produk/{id} */
    public function update(Request $request, int $id, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        $validated = $request->validate([
            'nama'        => ['required','string','max:150'],
            'deskripsi'   => ['required','string','max:2000'],
            'kategori'    => ['required','string','max:100'],
            'harga'       => ['required','numeric','min:0'],
            'stok'        => ['required','integer','min:0'],
            'foto_produk' => ['nullable','image','max:4096'],
        ]);

        $payload = [
            'nama'      => trim($validated['nama']),
            'deskripsi' => trim($validated['deskripsi']),
            'kategori'  => trim($validated['kategori']),
            'harga'     => $validated['harga'],
            'stok'      => $validated['stok'],
        ];

        $foto = $request->file('foto_produk'); // ✅ key HARUS sama

        try {
            $api->updatePetaniProduct($token, $id, $payload, $foto);

            // Update status & reset verifikasi di product_eligibilities agar admin memverifikasi ulang perubahan
            \DB::table('product_eligibilities')
                ->where('product_id', $id)
                ->update([
                    'kategori'        => 'Perlu pengecekan lebih lanjut',
                    'verified_at'     => null,
                    'verified_action' => null,
                    'updated_at'      => now(),
                ]);

            return redirect()
                ->route('petani.store')
                ->with('status', 'Produk berhasil diperbarui dan diajukan kembali.');
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['product' => $e->getMessage()])
                ->withInput();
        }
    }

    /** DELETE /petani/produk/{id} -> membatalkan/menghapus produk */
    public function destroy(int $id, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        try {
            $api->deleteMyProduct($token, $id);

            return redirect()
                ->route('petani.store')
                ->with('status', 'Produk berhasil dibatalkan / dihapus.');
        } catch (\Throwable $e) {
            try {
                \DB::table('products')->where('id', $id)->update(['deleted_at' => now()]);
                return redirect()
                    ->route('petani.store')
                    ->with('status', 'Produk berhasil dibatalkan / dihapus.');
            } catch (\Throwable $ex) {
                return back()->withErrors(['product' => 'Gagal menghapus produk: ' . $e->getMessage()]);
            }
        }
    }

}
