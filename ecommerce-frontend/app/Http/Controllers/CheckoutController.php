<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{
    // POST /buy-now  (dari detail produk)
    public function buyNow(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required','integer','exists:products,id'],
            'weight'     => ['required','string','max:20'],
            'qty'        => ['required','integer','min:1','max:99'],
        ]);

        $p = Product::with('seller')->findOrFail((int)$data['product_id']);

        $price = (int)$p->harga;
        $qty   = (int)$data['qty'];

        session()->put('checkout', [
            'source' => 'buy_now',
            'lines' => [[
                'key'        => null,
                'product_id' => (int)$p->id,
                'qty'        => $qty,
                'weight'     => $data['weight'],
                'price'      => $price,
                'total'      => $price * $qty,
            ]],
            'shipping' => 10000,
            'shippingName' => 'JNE Express',
            'shippingEta' => 'Garansi tiba 1 - 2 jam',
        ]);

        return redirect()->route('checkout');
    }

    // GET /checkout
    public function index(BackendApi $api)
    {
        $checkout = Session::get('checkout');
        if (!$checkout || empty($checkout['lines'])) {
            return redirect()->route('cart')->withErrors('Data checkout tidak ditemukan. Pilih produk dulu.');
        }

        $linesRaw = $checkout['lines'];
        $ids = collect($linesRaw)->pluck('product_id')->unique()->values()->all();
        $products = Product::whereIn('id', $ids)->with('seller')->get()->keyBy('id');

        // build lines untuk view (tambahkan object product untuk render)
        $lines = [];
        $totalWeight = 0;
        foreach ($linesRaw as $x) {
            $p = $products[$x['product_id']] ?? null;
            if (!$p) continue;

            $qty = (int)$x['qty'];
            $lines[] = [
                'key' => $x['key'] ?? null,
                'product_id' => (int)$p->id,
                'qty' => $qty,
                'weight' => $x['weight'] ?? '1kg',
                'price' => (int)$x['price'],
                'total' => (int)$x['total'],
                'product' => $p,
            ];

            // Estimasi berat dalam gram
            $wStr = strtolower($x['weight'] ?? '1kg');
            $wVal = (float) filter_var($wStr, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            $wGram = str_contains($wStr, 'kg') ? ($wVal * 1000) : ($wVal > 0 ? $wVal : 1000);
            $totalWeight += ($wGram * $qty);
        }

        if (empty($lines)) {
            return redirect()->route('cart')->withErrors('Data checkout tidak valid.');
        }

        if ($totalWeight <= 0) $totalWeight = 1000;

        $user = session('backend_user', []);
        $address = $user['alamat'] ?? 'Alamat belum diisi';

        // Hitung ongkir dinamis via RajaOngkir
        $shippingOptions = [];
        try {
            $res = $api->calculateShippingCost([
                'weight'  => (int)$totalWeight,
                'courier' => 'jne',
            ]);
            $shippingOptions = $res['data'] ?? [];
        } catch (\Throwable $e) {
            $shippingOptions = [
                ['courier' => 'JNE', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '2 - 3 HARI'],
                ['courier' => 'JNE', 'service' => 'OKE', 'description' => 'Ongkos Kirim Ekonomis', 'cost' => 9000, 'etd' => '3 - 4 HARI'],
            ];
        }

        $defaultOpt = $shippingOptions[0] ?? ['cost' => 10000, 'service' => 'REG', 'courier' => 'JNE', 'etd' => '2 - 3 HARI'];
        $shipping = (int)($checkout['shipping'] ?? $defaultOpt['cost']);
        $subtotal = collect($lines)->sum(fn($x) => (int)$x['total']);
        $grandTotal = $subtotal + $shipping;

        return view('checkout.index', [
            'lines' => $lines,
            'address' => $address,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'grandTotal' => $grandTotal,
            'shippingOptions' => $shippingOptions,
            'shippingName' => $checkout['shippingName'] ?? ($defaultOpt['courier'] . ' ' . $defaultOpt['service']),
            'shippingEta' => $checkout['shippingEta'] ?? ($defaultOpt['etd'] ?? '2 - 3 HARI'),
        ]);
    }

    // POST /checkout/place  (Buat Pesanan)
    public function place(Request $req, BackendApi $api)
    {
        $req->validate([
            'payment_method'   => 'required|in:bank,ewallet',
            'total_bayar'      => 'required|integer|min:1',
            'bank'             => 'nullable|string',
            'shipping_service' => 'required|string',
            'note'             => 'nullable|string',
        ]);

        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('login')->withErrors('Silakan login ulang.');
        }

        $checkout = Session::get('checkout');
        $line = $checkout['lines'][0] ?? null;

        if (!$line) {
            return redirect()->route('checkout')->withErrors('Data checkout kosong.');
        }

        // ambil productId & jumlah SETELAH $line ada
        $productId = (int) ($line['product_id'] ?? 0);
        $jumlah    = (int) ($line['qty'] ?? $line['jumlah'] ?? 0);

        if ($productId <= 0 || $jumlah <= 0) {
            return redirect()->route('checkout')
                ->withErrors('Data checkout tidak valid (product_id/jumlah kosong).');
        }

        logger()->info('CHECKOUT LINE DEBUG', [
            'line' => $line,
            'session_checkout' => $checkout,
            'payment_method_request' => $req->payment_method ?? null,
            'bank_request' => $req->bank ?? null,
        ]);

        // payload yang benar untuk Go (transfer/ewallet)
        $orderPayload = [
            'product_id' => $productId,
            'jumlah'     => $jumlah,
            'payment_method' => $req->payment_method === 'bank' ? 'transfer' : 'ewallet',
            'bank' => $req->payment_method === 'bank' ? ($req->bank ?? '') : '',
        ];

        logger()->info('PAYLOAD CREATE ORDER', ['payload' => $orderPayload]);

        // 1) Create Order
        $order = $api->createOrder($token, $orderPayload);

        $order_id = $order['order_id'] ?? null;
        if (!$order_id) {
            return redirect()->route('checkout')->withErrors('Order ID tidak ditemukan dari backend.');
        }

        // 2) Create Payment (Go: JSON)
        $api->createPayment($token, [
            'order_id' => (int) $order_id,
            'payment_method' => $req->payment_method === 'bank' ? 'transfer' : 'ewallet',
            'bank' => $req->payment_method === 'bank' ? ($req->bank ?? '') : '',
        ]);

        return redirect()->route('payment.show', $order_id);
    }

}
