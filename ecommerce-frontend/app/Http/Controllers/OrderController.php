<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BackendApi;

class OrderController extends Controller
{
    public function index(Request $request, BackendApi $api)
    {
        $tab = $request->query('tab', 'semua');
        $token = session('backend_token');

        if (!$token) {
            return redirect()->route('login.show');
        }

        try {
            // 1) ambil dari backend Go
            $res = $api->getMyOrdersPelanggan($token);

            // biasanya backend balikin: { data: [...] }
            $rawOrders = collect($res['data'] ?? []);

            // 2) mapping ke format Blade kamu
            $orders = $rawOrders->map(function ($o) {
                // sesuaikan berbagai kemungkinan nama field dari backend
                $store = $o['stores'] ?? $o['nama_toko'] ?? null;

                $itemsRaw = $o['items'] ?? $o['order_items'] ?? $o['detail'] ?? [];

                $items = collect($itemsRaw)->map(function ($it) {
                    $products = $it['product'] ?? $it['produk'] ?? null;

                    $name = $it['name']
                        ?? ($products['nama'] ?? null)
                        ?? ($products['name'] ?? null)
                        ?? '-';

                    $img = $it['img']
                        ?? ($products['foto_produk'] ?? null)
                        ?? ($products['image'] ?? null)
                        ?? null;

                    $qty = (int) ($it['qty'] ?? $it['jumlah'] ?? 0);
                    $price = (int) ($it['price'] ?? $it['harga'] ?? 0);

                    return [
                        'name'  => $name,
                        'img'   => $img,
                        'qty'   => $qty,
                        'price' => $price,
                    ];
                })->values()->all();

                $totalItems = collect($items)->sum('qty');

                // total bisa dari backend, kalau tidak ada hitung sendiri
                $totalPrice = (int) ($o['total']
                    ?? $o['total_price']
                    ?? $o['grand_total']
                    ?? collect($items)->sum(fn($i) => $i['qty'] * $i['price'])
                );

                $status = $o['status'] ?? 'proses';

                return [
                    'id'          => $o['id'] ?? $o['order_id'] ?? null,
                    'store_id'    => $store['id'] ?? $o['store_id'] ?? 0,
                    'store_name'  => $store['nama_toko'] ?? $store['name'] ?? $o['store_name'] ?? 'Toko',
                    'status'      => $status,
                    'items'       => $items,
                    'total_items' => $totalItems,
                    'total_price' => $totalPrice,
                ];
            });

            // 3) filter tab (kalau backend belum support status param)
            if ($tab !== 'semua') {
                $orders = $orders->filter(fn($o) => ($o['status'] ?? null) === $tab)->values();
            }

            $user = session('backend_user', []);
            $userId = (int)($user['id'] ?? $user['ID'] ?? 0);
            $orderIds = $orders->pluck('id')->filter()->all();
            $myReviews = \App\Models\Review::whereIn('order_id', $orderIds)
                ->where('user_id', $userId)
                ->get()
                ->keyBy('order_id');

            return view('orders.index', [
                'tab' => $tab,
                'orders' => $orders,
                'myReviews' => $myReviews,
            ]);

        } catch (\Throwable $e) {
            return view('orders.index', [
                'tab' => $tab,
                'orders' => collect(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function show($id, BackendApi $api)
    {
        $token = session('backend_token');
        if (!$token) return redirect()->route('login.show');

        try {
            $res = $api->getOrderDetail($token, $id);
            $order = $res['data'] ?? $res;

            return view('orders.show', compact('order'));
        } catch (\Throwable $e) {
            return redirect()->route('orders')->with('error', $e->getMessage());
        }
    }
}
