<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PetaniOrderController extends Controller
{
    /** GET /petani/pesanan */
    public function index(Request $request, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        $params = array_filter([
            'q'    => $request->get('q'),
            'tab'  => $request->get('tab', 'baru'), // baru/dikemas/dikirim/selesai/dibatalkan/semua
            'sort' => $request->get('sort', 'terbaru'), // terbaru/terlama
        ], fn($v) => $v !== null && $v !== '');

        $orders = [];
        try {
            $res = $api->getMyOrders($token, $params);

            // parsing fleksibel: data/items/orders
            $data = $res['data'] ?? null;

            if (is_array($data) && array_is_list($data)) {
                $orders = $data;
            } elseif (is_array($data)) {
                $orders = $data['orders'] ?? $data['items'] ?? $data['data'] ?? [];
            } else {
                $orders = $res['orders'] ?? $res['items'] ?? [];
            }

            if (!is_array($orders)) $orders = [];

            // normalisasi minimal supaya Blade aman
            $orders = array_map(function ($o) {
                if (is_object($o)) $o = (array) $o;

                $o['id'] = $o['id'] ?? $o['ID'] ?? $o['order_id'] ?? null;

                // ✅ NORMALISASI STATUS (FIX)
                $o['status'] = strtolower($o['status'] ?? $o['Status'] ?? '');
                if ($o['status'] === '') {
                    $o['status'] = 'paid';
                }

                $o['code'] = $o['code'] ?? $o['kode'] ?? $o['order_code'] ?? ($o['id'] ? "ORD-{$o['id']}" : 'ORD-XXXX');

                $items = $o['items'] ?? $o['Items'] ?? $o['order_items'] ?? [];
                if (is_object($items)) $items = (array) $items;
                $o['items'] = is_array($items) ? $items : [];

                return $o;
            }, $orders);

        } catch (\Throwable $e) {
            // kalau error, tetap render empty state
            $orders = [];
        }

        return view('petani.orders.index', compact('orders'));
    }

    /** GET /petani/pesanan/{id} */
    public function show($id, BackendApi $api)
    {
        $token = session('backend_token');

        try {
            $res = $api->getMyOrderDetail($token, $id);
            $order = $res['data'] ?? $res;

            return view('petani.orders.show', compact('order'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function process(int $id, BackendApi $api)
    {
        $token = Session::get('backend_token');
        if (!$token) return redirect()->route('login');

        try {
            // ✅ sesuai request kamu: klik proses -> status langsung "shipped" (dikirim)
            $api->updatePetaniOrderStatus($token, $id, 'shipped');

            return back()->with('success', 'Pesanan berhasil diproses dan masuk status DIKIRIM.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

}
