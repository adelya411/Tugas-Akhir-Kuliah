<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class AdminRankingController extends Controller
{
    public function petani(BackendApi $api)
    {
        $token = Session::get('backend_token');
        $res = $api->adminGetPetaniRanking($token);
        $rows = $res['data'] ?? $res ?? [];

        return view('admin.ranking.petani', compact('rows'));
    }

    public function cf(Request $request)
    {
        $token = session('backend_token');

        if (!$token) {
            return redirect()->route('admin.login');
        }

        $statusFilter = $request->get('status', 'all');

        $baseCount = DB::table('products')
            ->leftJoin('product_eligibilities', 'products.id', '=', 'product_eligibilities.product_id')
            ->whereNull('products.deleted_at');

        $counts = [
            'all'       => (clone $baseCount)->count(),
            'layak'     => (clone $baseCount)->where('product_eligibilities.verified_action', 'approve')->count(),
            'perlu_cek' => (clone $baseCount)->where('product_eligibilities.verified_action', 'reject')->count(),
            'pending'   => (clone $baseCount)->where(function ($q) {
                $q->whereNull('product_eligibilities.verified_at')
                  ->orWhereNull('product_eligibilities.verified_action');
            })->count(),
        ];

        $query = DB::table('products')
            ->leftJoin('product_eligibilities', 'products.id', '=', 'product_eligibilities.product_id')
            ->leftJoin('users', 'products.user_id', '=', 'users.id')
            ->leftJoin('stores', 'products.user_id', '=', 'stores.owner_id')
            ->whereNull('products.deleted_at')
            ->select(
                'products.id',
                'products.user_id',
                'products.nama',
                'products.kategori',
                'products.harga',
                'products.stok',
                'products.foto_produk',
                'product_eligibilities.cf',
                DB::raw("COALESCE(product_eligibilities.kategori, 'Perlu pengecekan lebih lanjut') as kategori_cf"),
                'product_eligibilities.verified_at',
                'product_eligibilities.verified_action',
                'users.nama_lengkap as seller_name',
                'stores.nama_toko'
            )
            ->orderByRaw('COALESCE(product_eligibilities.cf, 0) DESC')
            ->orderByDesc('products.id');

        if ($statusFilter === 'layak') {
            $query->where('product_eligibilities.verified_action', 'approve');
        } elseif ($statusFilter === 'perlu_cek') {
            $query->where('product_eligibilities.verified_action', 'reject');
        } elseif ($statusFilter === 'pending') {
            $query->where(function ($q) {
                $q->whereNull('product_eligibilities.verified_at')
                  ->orWhereNull('product_eligibilities.verified_action');
            });
        }

        $products = $query->get();

        return view('admin.ranking.cf', compact('products', 'statusFilter', 'counts'));
    }

    public function verifyProduct(Request $request, $id)
    {
        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('admin.login');
        }

        $validated = $request->validate([
            'status' => 'required|in:Layak jual,Perlu pengecekan lebih lanjut',
        ]);

        $status = $validated['status'];
        $action = $status === 'Layak jual' ? 'approve' : 'reject';

        $product = DB::table('products')->where('id', $id)->first();
        if (!$product) {
            return back()->with('error', 'Produk tidak ditemukan.');
        }

        $existing = DB::table('product_eligibilities')->where('product_id', $id)->first();
        $cf = $existing ? $existing->cf : 0.65;

        DB::table('product_eligibilities')->updateOrInsert(
            ['product_id' => $id],
            [
                'cf'              => $cf,
                'kategori'        => $status,
                'verified_at'     => now(),
                'verified_action' => $action,
                'updated_at'      => now(),
            ]
        );

        $msg = $status === 'Layak jual'
            ? "Produk '{$product->nama}' berhasil diverifikasi admin (Tiket Hijau: Layak Jual). Produk kini tampil di katalog pelanggan."
            : "Produk '{$product->nama}' berhasil diverifikasi admin (Tiket Merah: Perlu Tindak Lanjut). Produk disembunyikan dari katalog pelanggan.";

        return back()->with('status', $msg);
    }
}
