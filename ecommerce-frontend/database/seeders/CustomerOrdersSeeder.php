<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CustomerOrdersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // 6 Pelanggan dan masing-masing 1 produk yang dipesan
        $ordersToCreate = [
            [
                'user_id'    => 2, // Pelanggan Pertama
                'product_id' => 1, // Bawang Merah Super Canduang 1 kg
                'jumlah'     => 2,
                'bank'       => 'BNI',
                'status'     => 'completed',
            ],
            [
                'user_id'    => 5, // Rahmat Hidayat
                'product_id' => 4, // Bawang Merah 1 kg Besar Super
                'jumlah'     => 1,
                'bank'       => 'BCA',
                'status'     => 'completed',
            ],
            [
                'user_id'    => 6, // Siti Nurhaliza
                'product_id' => 9, // Bawang Merah Super Jumbo Canduang 1 kg
                'jumlah'     => 2,
                'bank'       => 'BRI',
                'status'     => 'completed',
            ],
            [
                'user_id'    => 7, // Budi Santoso
                'product_id' => 7, // Bibit Bawang Merah SS Sakato Unggul 1 kg
                'jumlah'     => 1,
                'bank'       => 'Mandiri',
                'status'     => 'completed',
            ],
            [
                'user_id'    => 8, // Dewi Anggraini
                'product_id' => 12, // Bawang Merah Goreng Renyah Gurih 1 kg
                'jumlah'     => 3,
                'bank'       => 'BNI',
                'status'     => 'completed',
            ],
            [
                'user_id'    => 9, // Fajri Ramadhan
                'product_id' => 14, // Bawang Merah Ikat Daun Kering Asli Agam 1 kg
                'jumlah'     => 2,
                'bank'       => 'BCA',
                'status'     => 'completed',
            ],
        ];

        $ongkirFixed = 10000;

        foreach ($ordersToCreate as $idx => $item) {
            $user = DB::table('users')->where('id', $item['user_id'])->first();
            $product = DB::table('products')->where('id', $item['product_id'])->first();

            if (!$user || !$product) {
                continue;
            }

            // Cek apakah user sudah punya order produk ini
            $existingItem = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.user_id', $user->id)
                ->where('order_items.product_id', $product->id)
                ->first();

            if ($existingItem) {
                continue; // Sudah pesan produk ini
            }

            $hargaSatuan = (int) $product->harga;
            $jumlah = (int) $item['jumlah'];
            $subtotal = $hargaSatuan * $jumlah;
            $totalHarga = $subtotal + $ongkirFixed;

            $dateStr = $now->format('Ymd');
            $randomHex = substr(md5(uniqid((string)rand(), true)), 0, 6);
            $paymentRef = 'PAY-' . $dateStr . '-' . $randomHex;

            // Insert ke orders
            $orderId = DB::table('orders')->insertGetId([
                'user_id'          => $user->id,
                'status'           => $item['status'],
                'subtotal_harga'   => $subtotal,
                'ongkir'           => $ongkirFixed,
                'total_harga'      => $totalHarga,
                'alamat_kirim'     => $user->alamat ?? 'Alamat Pemesan',
                'order_no'         => 'PENDING',
                'payment_method'   => 'transfer',
                'payment_status'   => 'paid',
                'payment_ref'      => $paymentRef,
                'bank'             => $item['bank'],
                'pay_until'        => $now->copy()->addHours(2),
                'payment_proof_url'=> 'uploads/payments/proof_demo.jpg',
                'paid_at'          => $now->copy()->subHours(1),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            // Update order_no berbasis orderId
            $orderNo = sprintf('MAMI-%s-%06d', $dateStr, $orderId);
            DB::table('orders')->where('id', $orderId)->update(['order_no' => $orderNo]);

            // Insert ke order_items
            DB::table('order_items')->insert([
                'order_id'   => $orderId,
                'product_id' => $product->id,
                'jumlah'     => $jumlah,
                'harga'      => $hargaSatuan,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Insert ke payments
            DB::table('payments')->insert([
                'order_id'    => $orderId,
                'metode'      => 'transfer',
                'subtotal'    => $subtotal,
                'ongkir'      => $ongkirFixed,
                'total_bayar' => $totalHarga,
                'status'      => 'paid',
                'bukti_bayar' => 'uploads/payments/proof_demo.jpg',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            // Potong stok produk
            if ((int)$product->stok >= $jumlah) {
                DB::table('products')->where('id', $product->id)->decrement('stok', $jumlah);
            }
        }
    }
}
