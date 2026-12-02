<?php

// app/Http/Controllers/ProductController.php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
 use App\Models\ProductReview;
 use App\Models\Review;

class ProductController extends Controller
{
    public function show(Product $product)
    {
        $product->load(['seller', 'eligibility']);

        // Pastikan hanya produk yang sudah disetujui (Layak jual) yang bisa dilihat pelanggan umum
        $kategoriCf = $product->eligibility->kategori ?? null;
        $isEligible = in_array($kategoriCf, ['Layak jual', 'Sangat layak dijual']);

        $currentUser = session('backend_user');
        $isOwnerOrAdmin = $currentUser && (
            ($currentUser['role'] ?? '') === 'Admin' ||
            ($currentUser['id'] ?? null) == $product->user_id
        );

        if (!$isEligible && !$isOwnerOrAdmin) {
            return redirect()->route('products.index')
                ->with('error', 'Produk ini sedang dalam proses pengecekan atau belum tersedia untuk dibeli.');
        }

        $reviews = ProductReview::with('user')
            ->where('product_id', $product->id)
            ->latest()
            ->get();

        // Hitung total terjual dari database
        $terjual = \DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereIn('orders.status', ['paid', 'processing', 'shipped', 'completed'])
            ->sum('order_items.jumlah');
        $product->terjual = (int)$terjual;

        return view('products.detail', [
            'product' => $product,
            'reviews' => $reviews,
            'sellerTotalReviews' => 0,
            'sellerTotalProducts' => 0,
        ]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->get('q'));

        // Query dasar: HANYA produk yang sudah lolos verifikasi admin ("Layak jual" / "Sangat layak dijual")
        $base = Product::select(
                'products.*',
                'product_eligibilities.cf',
                'product_eligibilities.kategori as kategori_cf'
            )
            ->join('product_eligibilities', 'products.id', '=', 'product_eligibilities.product_id')
            ->whereIn('product_eligibilities.kategori', ['Layak jual', 'Sangat layak dijual'])
            ->whereNull('products.deleted_at')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('products.nama', 'like', "%{$q}%")
                        ->orWhere('products.kategori', 'like', "%{$q}%");
                });
            });

        // Produk Terlaris: dari produk layak jual, pakai total_review & avg_rating
        $topProducts = (clone $base)
            ->orderByDesc('products.total_review')
            ->orderByDesc('products.avg_rating')
            ->limit(8)
            ->get();

        // Rekomendasi: disusun dari nilai CF terbesar ke terkecil
        $recommended = (clone $base)
            ->orderByRaw('COALESCE(product_eligibilities.cf, 0) DESC')
            ->orderByDesc('products.avg_rating')
            ->orderByDesc('products.id')
            ->get();

        return view('products.index', compact('topProducts', 'recommended', 'q'));
    }

    public function detail($id, BackendApi $api)
    {
        $product = Product::find($id);
        if (!$product) {
            abort(404, 'Produk tidak ditemukan');
        }

        return $this->show($product);
    }

    public function image(Request $request)
    {
        $path = $request->query('path'); // contoh: uploads/products/abc.png

        if (!$path) {
            abort(404);
        }

        // ubah backslash jadi slash
        $path = str_replace('\\', '/', $path);

        // GANTI dengan base URL backend kamu
        $backendBaseUrl = 'http://localhost:8084';
        // contoh lain: https://api.mami.com

        $url = rtrim($backendBaseUrl, '/') . '/' . ltrim($path, '/');

        $response = Http::get($url);

        if (!$response->ok()) {
            abort(404);
        }

        return response($response->body(), 200)
            ->header('Content-Type', $response->header('Content-Type') ?? 'image/png')
            ->header('Cache-Control', 'public, max-age=86400');
    }

}
