<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    // GET /cart
    public function index()
    {
        $cart = session('cart', []); // key => [product_id, qty, weight]
        $ids = collect($cart)->pluck('product_id')->unique()->values()->all();

        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        // group by seller(user_id)
        $groups = [];
        $sellers = []; // kalau kamu punya model User relasi seller, bisa isi. Sekarang amanin dulu.

        foreach ($cart as $key => $item) {
            $p = $products[$item['product_id']] ?? null;
            if (!$p) continue;

            $sellerId = (int)($p->user_id ?? 0);
            $groups[$sellerId][] = [
                'key' => $key,
                'item' => $item,
                'product' => $p,
            ];
        }

        // helper img
        $imgOf = function ($p) {
            if (!$p) return asset('pictures/placeholder.png');
            if (!$p->foto_produk) return asset('pictures/placeholder.png');

            // foto dari backend (path disimpan di DB)
            return route('product.image', ['path' => $p->foto_produk]);
        };

        return view('cart.index', compact('groups', 'sellers', 'imgOf'));
    }

    // POST /cart/add
    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required','integer','exists:products,id'],
            'qty'        => ['required','integer','min:1','max:99'],
            'weight'     => ['required','string','max:20'],
        ]);

        $cart = session('cart', []);

        // key unik: product + weight (biar varian berat beda item)
        $key = $data['product_id'].'|'.Str::slug($data['weight']);

        if (isset($cart[$key])) {
            $cart[$key]['qty'] = min(99, (int)$cart[$key]['qty'] + (int)$data['qty']);
        } else {
            $cart[$key] = [
                'product_id' => (int)$data['product_id'],
                'qty' => (int)$data['qty'],
                'weight' => $data['weight'],
            ];
        }

        session()->put('cart', $cart);

        return redirect()->route('cart.add')->with('status', 'Produk masuk ke keranjang.');
    }

    // POST /cart/update (update qty 1 item)
    public function update(Request $request)
    {
        $data = $request->validate([
            'key' => ['required','string'],
            'qty' => ['required','integer','min:1','max:99'],
        ]);

        $cart = session('cart', []);
        if (!isset($cart[$data['key']])) {
            return back()->withErrors('Item tidak ditemukan di keranjang.');
        }

        $cart[$data['key']]['qty'] = (int)$data['qty'];
        session()->put('cart', $cart);

        return back()->with('status', 'Kuantitas diperbarui.');
    }

    // POST /cart/remove
    public function remove(Request $request)
    {
        $data = $request->validate([
            'key' => ['required','string'],
        ]);

        $cart = session('cart', []);
        unset($cart[$data['key']]);
        session()->put('cart', $cart);

        return back()->with('status', 'Item dihapus.');
    }

    // POST /cart/checkout  (ambil keys[] -> build session('checkout') -> redirect /checkout)
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'keys'   => ['required','array','min:1'],
            'keys.*' => ['string'],
        ]);

        $cart = session('cart', []);
        $selected = [];

        foreach ($data['keys'] as $key) {
            if (isset($cart[$key])) $selected[$key] = $cart[$key];
        }

        if (empty($selected)) {
            return redirect()->route('cart')->withErrors('Pilih produk dulu.');
        }

        $ids = collect($selected)->pluck('product_id')->unique()->values()->all();
        $products = Product::whereIn('id', $ids)->with('seller')->get()->keyBy('id');

        $lines = [];
        foreach ($selected as $key => $item) {
            $p = $products[$item['product_id']] ?? null;
            if (!$p) continue;

            $price = (int)$p->harga;
            $qty   = (int)$item['qty'];

            $lines[] = [
                'key'        => $key,
                'product_id' => (int)$p->id,
                'qty'        => $qty,
                'weight'     => $item['weight'],
                'price'      => $price,
                'total'      => $price * $qty,
                'product'    => $p, // buat render checkout
            ];
        }

        if (empty($lines)) {
            return redirect()->route('cart')->withErrors('Data produk tidak valid.');
        }

        // simpan checkout session
        session()->put('checkout', [
            'source' => 'cart',
            'keys' => array_column($lines, 'key'),
            'lines' => $this->stripProductObject($lines),
            'shipping' => 10000,
            'shippingName' => 'JNE Express',
            'shippingEta' => 'Garansi tiba 1 - 2 jam',
        ]);

        return redirect()->route('checkout');
    }

    private function stripProductObject(array $lines): array
    {
        // session tidak ideal menyimpan object besar.
        // simpan minimalnya saja, product nanti di-load ulang di CheckoutController@index
        return array_map(function ($x) {
            return [
                'key' => $x['key'] ?? null,
                'product_id' => $x['product_id'],
                'qty' => $x['qty'],
                'weight' => $x['weight'],
                'price' => $x['price'],
                'total' => $x['total'],
            ];
        }, $lines);
    }
}
