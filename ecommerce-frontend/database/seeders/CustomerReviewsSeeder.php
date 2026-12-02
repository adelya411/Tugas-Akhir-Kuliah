<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CustomerReviewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // Ulasan terbaik dari setiap pelanggan untuk pesanan mereka (termasuk pesanan awal)
        $reviewsData = [
            [
                'order_id'   => 3,
                'user_id'    => 2, // Pelanggan Pertama
                'product_id' => 2, // Bawang Merah Segar Petik Kebun 1 kg
                'rating'     => 5,
                'komentar'   => "Bawangnya sangat bagus dan segar, pengiriman cepat!",
                'quality'    => [
                    'warna'       => 0.8,
                    'tekstur'     => 0.8,
                    'aroma'       => 1.0,
                    'ukuran'      => 0.8,
                    'kerusakan'   => 0.8,
                    'umur_simpan' => 0.8,
                ],
            ],
            [
                'order_id'   => 2,
                'user_id'    => 2, // Pelanggan Pertama
                'product_id' => 3, // Bawang Merah Pilihan Ready Stock 1 kg
                'rating'     => 5,
                'komentar'   => "Barang sampai dengan baik, kurirnya juga baik, bawangnya juga sesuai dengan gambar, penjual merespon dengan baik dan ramah",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 0.8,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
            [
                'order_id'   => 4,
                'user_id'    => 2, // Pelanggan Pertama
                'product_id' => 1, // Bawang Merah Super Canduang 1 kg
                'rating'     => 5,
                'komentar'   => "Bawang merah super Canduang kualitas luar biasa, siung besar dan sangat wangi saat ditumis. Pengiriman cepat dan seller sangat ramah!",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 1.0,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
            [
                'order_id'   => 5,
                'user_id'    => 5, // Rahmat Hidayat
                'product_id' => 4, // Bawang Merah 1 kg Besar Super
                'rating'     => 5,
                'komentar'   => "Bawang merah besar super kualitas top! Keringnya pas, aromanya tajam dan mantap. Sangat puas belanja hasil tani lokal di MAMI!",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 1.0,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
            [
                'order_id'   => 6,
                'user_id'    => 6, // Siti Nurhaliza
                'product_id' => 9, // Bawang Merah Super Jumbo Canduang 1 kg
                'rating'     => 5,
                'komentar'   => "Bawang super jumbo terbaik dari Canduang Agam! Bagus banget buat olahan bumbu rendang dan gulai. Pengemasan sangat rapi dan produk super segar.",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 1.0,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
            [
                'order_id'   => 7,
                'user_id'    => 7, // Budi Santoso
                'product_id' => 7, // Bibit Bawang Merah SS Sakato Unggul 1 kg
                'rating'     => 5,
                'komentar'   => "Bibit bawang SS Sakato yang sangat berkualitas! Umbinya tua dan bernas, calon tunasnya sehat dan siap tanam di lahan perkebunan.",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 1.0,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
            [
                'order_id'   => 8,
                'user_id'    => 8, // Dewi Anggraini
                'product_id' => 12, // Bawang Merah Goreng Renyah Gurih 1 kg
                'rating'     => 5,
                'komentar'   => "Bawang merah goreng renyah dan gurih sekali! Digoreng garing tidak mudah gosong, harumnya wangi khas. Pasti akan berlangganan terus di toko ini!",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 1.0,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
            [
                'order_id'   => 9,
                'user_id'    => 9, // Fajri Ramadhan
                'product_id' => 14, // Bawang Merah Ikat Daun Kering Asli Agam 1 kg
                'rating'     => 5,
                'komentar'   => "Bawang merah ikat kering asli Agam mantap luar biasa! Kadar air rendah, diikat rapi, dipajang gantung di dapur awet banget tanpa gampang busuk.",
                'quality'    => [
                    'warna'       => 1.0,
                    'tekstur'     => 1.0,
                    'aroma'       => 1.0,
                    'ukuran'      => 1.0,
                    'kerusakan'   => 1.0,
                    'umur_simpan' => 1.0,
                ],
            ],
        ];

        foreach ($reviewsData as $row) {
            $existingReview = DB::table('reviews')
                ->where('order_id', $row['order_id'])
                ->where('product_id', $row['product_id'])
                ->where('user_id', $row['user_id'])
                ->first();

            if ($existingReview) {
                $reviewId = $existingReview->id;
                DB::table('reviews')->where('id', $reviewId)->update([
                    'rating'     => $row['rating'],
                    'komentar'   => $row['komentar'],
                    'updated_at' => $now,
                ]);
            } else {
                $reviewId = DB::table('reviews')->insertGetId([
                    'order_id'     => $row['order_id'],
                    'product_id'   => $row['product_id'],
                    'user_id'      => $row['user_id'],
                    'rating'       => $row['rating'],
                    'komentar'     => $row['komentar'],
                    'edited_count' => 0,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }

            // Upsert ke product_customer_qualities
            $existingCustomerQuality = DB::table('product_customer_qualities')
                ->where('review_id', $reviewId)
                ->first();

            $q = $row['quality'];

            if ($existingCustomerQuality) {
                DB::table('product_customer_qualities')->where('id', $existingCustomerQuality->id)->update([
                    'product_id'  => $row['product_id'],
                    'user_id'     => $row['user_id'],
                    'warna'       => $q['warna'],
                    'tekstur'     => $q['tekstur'],
                    'aroma'       => $q['aroma'],
                    'ukuran'      => $q['ukuran'],
                    'kerusakan'   => $q['kerusakan'],
                    'umur_simpan' => $q['umur_simpan'],
                    'updated_at'  => $now,
                ]);
            } else {
                DB::table('product_customer_qualities')->insert([
                    'review_id'   => $reviewId,
                    'product_id'  => $row['product_id'],
                    'user_id'     => $row['user_id'],
                    'warna'       => $q['warna'],
                    'tekstur'     => $q['tekstur'],
                    'aroma'       => $q['aroma'],
                    'ukuran'      => $q['ukuran'],
                    'kerusakan'   => $q['kerusakan'],
                    'umur_simpan' => $q['umur_simpan'],
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }

            // Recalculate avg_rating & total_review untuk produk
            $avg = DB::table('reviews')->where('product_id', $row['product_id'])->avg('rating');
            $count = DB::table('reviews')->where('product_id', $row['product_id'])->count();

            DB::table('products')->where('id', $row['product_id'])->update([
                'avg_rating'   => round((float)$avg, 2),
                'total_review' => $count,
                'updated_at'   => $now,
            ]);
        }
    }
}
