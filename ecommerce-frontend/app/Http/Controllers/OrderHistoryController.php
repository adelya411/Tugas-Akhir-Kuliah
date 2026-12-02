<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class OrderHistoryController extends Controller
{
    public function show(Request $request, $no)
    {
        $status = $request->query('status', 'proses'); // proses|selesai

        $progress = [
            ['label' => 'Pesanan Dibuat', 'time' => '13.45'],
            ['label' => 'Pesanan Dikonfirmasi', 'time' => '13.46'],
            ['label' => 'Pesanan Diambil', 'time' => '13.52'],
            ['label' => 'Pesanan Selesai', 'time' => '14.25'],
        ];

        // sampai step ke berapa yang aktif
        $activeStep = $status === 'selesai' ? 4 : 2;

        $driver = [
            'name' => 'Pratama Surya',
            'plate' => 'BA 3256 FI',
            'rating' => 4.9,
        ];

        $seller = [
            'id' => 1,
            'name' => 'Abang Sayur',
            'address' => 'Canduang, Canduang Koto Laweh',
        ];

        $delivery = [
            'name' => 'Jalan Raya Simpang Bukik, Simpang Bukik, Agam',
            'receiver' => 'Adelya Suryani (+62) 823-8854-5032',
        ];

        $items = [
            ['name' => 'Bawang Merah Jumbo 1Kg', 'price' => 15000, 'qty' => 2, 'img' => asset('pictures/bawang.png')],
            ['name' => 'Bawang Merah Jumbo 1Kg', 'price' => 15000, 'qty' => 1, 'img' => asset('pictures/bawang.png')],
        ];

        $subtotal = collect($items)->sum(fn($i) => $i['price'] * $i['qty']);
        $shipping = 8000;
        $total = $subtotal + $shipping;

        $meta = [
            'order_no' => "#$no",
            'method' => 'Transfer Bank',
            'order_time' => '2 Feb 2026 13.45',
        ];

        return view('orders.history', compact(
            'status','progress','activeStep','driver','seller','delivery','items',
            'subtotal','shipping','total','meta'
        ));
    }
}
