<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BawangMerahProductsSeeder extends Seeder
{
    /**
     * Helper to compute Certainty Factor (Combine CF)
     */
    private function calculateCF(array $factors, array $weights): array
    {
        $cf = 0.0;
        $details = [];

        foreach ($factors as $factor => $value) {
            $weight = $weights[$factor] ?? 0.16;
            $userVal = max(0.0, min(1.0, (float)$value));
            $ruleVal = max(0.0, min(1.0, (float)$weight));

            $evidence = $userVal * $ruleVal;
            $cf = $cf + $evidence * (1.0 - $cf);

            $details[$factor] = round($userVal * $ruleVal, 4);
        }

        $cfFinal = round($cf, 2);

        $kategori = 'Layak jual';
        if ($cfFinal >= 0.8) {
            $kategori = 'Sangat layak dijual';
        } elseif ($cfFinal >= 0.6) {
            $kategori = 'Layak jual';
        } elseif ($cfFinal >= 0.4) {
            $kategori = 'Perlu pengecekan lebih lanjut';
        } else {
            $kategori = 'Tidak layak jual';
        }

        return [
            'cf' => $cfFinal,
            'kategori' => $kategori,
        ];
    }

    public function run(): void
    {
        $now = Carbon::now();

        // Bobot pakar dari database / default
        $weights = [
            'warna'       => 0.18,
            'tekstur'     => 0.18,
            'aroma'       => 0.18,
            'ukuran'      => 0.14,
            'kerusakan'   => 0.16,
            'umur_simpan' => 0.16,
        ];

        // Daftar 5 produk per petani (User ID 1, 3, 4)
        $productsByPetani = [
            // ==========================================
            // PETANI 1: User ID 1 (Petani Pertama / Toko Cil 1)
            // ==========================================
            1 => [
                [
                    'id'          => 1, // update existing
                    'nama'        => 'Bawang Merah Super Canduang 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 38000,
                    'stok'        => 150,
                    'deskripsi'   => "Bawang merah super kualitas unggulan Jorong XX Koto Laweh, Canduang. Berukuran besar, siung padat bulat, beraroma tajam segar khas lereng pegunungan Agam, dan berwarna merah keunguan pekat. Sangat cocok untuk bumbu dapur harian dan usaha kuliner.",
                    'foto_produk' => 'uploads/products/1783244824_Bawang merah 5.jpeg',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 1.0, 'kerusakan' => 1.0, 'umur_simpan' => 0.8
                    ]
                ],
                [
                    'id'          => 2, // update existing
                    'nama'        => 'Bawang Merah Segar Petik Kebun 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 35000,
                    'stok'        => 450,
                    'deskripsi'   => "Bawang merah segar hasil panen langsung dari kebun petani lokal Canduang. Memiliki aroma khas yang kuat, tekstur padat tidak gembos, dan dipetik saat matang optimal. Pilihan tepat untuk kebutuhan bumbu dapur sehari-hari yang wangi dan lezat.",
                    'foto_produk' => 'uploads/products/1783246838_Bawangkecil.jpg',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 0.8, 'aroma' => 1.0, 'ukuran' => 0.8, 'kerusakan' => 0.8, 'umur_simpan' => 0.8
                    ]
                ],
                [
                    'id'          => 3, // update existing
                    'nama'        => 'Bawang Merah Pilihan Ready Stock 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 40000,
                    'stok'        => 300,
                    'deskripsi'   => "Bawang merah kualitas terbaik pilihan petani. Setiap hari ready stock segar sehingga pesanan langsung diproses cepat. Siung utuh, bersih dari tanah, dan aroma wangi gurih saat ditumis. Pembelian tanpa batas minimal, fresh langsung dari petani.",
                    'foto_produk' => 'uploads/products/1791201713_Bawang Merah.png',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 0.6, 'kerusakan' => 0.8, 'umur_simpan' => 1.0
                    ]
                ],
                [
                    'id'          => 7,
                    'nama'        => 'Bibit Bawang Merah SS Sakato Unggul 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 46000,
                    'stok'        => 120,
                    'deskripsi'   => "Bibit bawang merah varietas SS Sakato lokal Canduang Agam. Umbi bibit tua pilihan yang telah melalui proses penjemuran kering simpan optimal, bebas hama penyakit, dan mata tunas aktif siap tanam di lahan perkebunan maupun polybag.",
                    'foto_produk' => 'uploads/products/1771046646_Bawang merah 7.jpg',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 0.8, 'ukuran' => 0.8, 'kerusakan' => 1.0, 'umur_simpan' => 1.0
                    ]
                ],
                [
                    'id'          => 8,
                    'nama'        => 'Bawang Merah Ikat Rogol Kering Gantung 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 42000,
                    'stok'        => 100,
                    'deskripsi'   => "Bawang merah rogol ikatan gantung tradisional khas Minangkabau. Dikeringkan alami dengan daun tangkai terikat rapi, kadar air sangat rendah sehingga tahan disimpan hingga 3 bulan tanpa cepat susut ataupun busuk di suhu ruang.",
                    'foto_produk' => 'uploads/products/1771416310_Bawang gantung.webp',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 0.8, 'kerusakan' => 1.0, 'umur_simpan' => 1.0
                    ]
                ],
            ],

            // ==========================================
            // PETANI 2: User ID 3 (Adinda Siti Jannah / Toko Adinda)
            // ==========================================
            3 => [
                [
                    'id'          => 9,
                    'nama'        => 'Bawang Merah Super Jumbo Canduang 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 46000,
                    'stok'        => 200,
                    'deskripsi'   => "Bawang merah varietas unggul panen dataran tinggi Canduang Agam. Ukuran siung besar padat, kulit kering berlapis warna merah merona mengkilap, dan aroma harum sedap. Sangat istimewa untuk olahan rendang, gulai, dan masakan khas Minang.",
                    'foto_produk' => 'uploads/products/1771379433_Bawang Merah.png',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 1.0, 'kerusakan' => 1.0, 'umur_simpan' => 0.8
                    ]
                ],
                [
                    'id'          => 10,
                    'nama'        => 'Bibit Bawang Merah Siap Tanam Pilihan 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 48000,
                    'stok'        => 120,
                    'deskripsi'   => "Bibit umbi bawang merah berkualitas tinggi dari indukan pilihan Toko Adinda di Koto Laweh. Umbi bernas, kering angin sempurna, daya kecambah tinggi, dan siap disemai di bedengan maupun polybag rumah tangga.",
                    'foto_produk' => 'uploads/products/1791406766_Bawang merah 7.jpg',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 0.8, 'ukuran' => 0.8, 'kerusakan' => 1.0, 'umur_simpan' => 1.0
                    ]
                ],
                [
                    'id'          => 11,
                    'nama'        => 'Bawang Merah Rogol Gantung Tahan Simpan 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 44000,
                    'stok'        => 180,
                    'deskripsi'   => "Bawang merah ikatan gantung panen petani lokal Koto Laweh. Diikat rapi dengan daun kering alami, minim penyusutan berat, dan awet disimpan di dapur hingga berbulan-bulan tanpa memerlukan lemari es.",
                    'foto_produk' => 'uploads/products/1771416310_Bawang gantung.webp',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 0.8, 'kerusakan' => 1.0, 'umur_simpan' => 1.0
                    ]
                ],
                [
                    'id'          => 12,
                    'nama'        => 'Bawang Merah Goreng Renyah Gurih 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 42000,
                    'stok'        => 250,
                    'deskripsi'   => "Bawang merah kadar air rendah khusus olahan taburan bawang goreng renyah. Siung sedang padat mudah diiris tipis, tidak lembek, tidak mudah gosong saat digoreng, dan menghasilkan aroma harum gurih menggugah selera.",
                    'foto_produk' => 'uploads/products/1771536005_Bawangkecil.jpg',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 0.6, 'kerusakan' => 1.0, 'umur_simpan' => 0.8
                    ]
                ],
                [
                    'id'          => 13,
                    'nama'        => 'Bawang Merah Campur Segar Ekonomis 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 36000,
                    'stok'        => 350,
                    'deskripsi'   => "Bawang merah campuran siung besar dan sedang kualitas segar baru petik. Harga terjangkau untuk kebutuhan belanja harian rumah tangga, rasa pedas manis alami, dan kondisi siung utuh terjamin kesegarannya.",
                    'foto_produk' => 'uploads/products/1771079938_Bawang merah 2.jpg',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 0.8, 'aroma' => 0.8, 'ukuran' => 0.6, 'kerusakan' => 0.8, 'umur_simpan' => 0.8
                    ]
                ],
            ],

            // ==========================================
            // PETANI 3: User ID 4 (Yanto Pradana / Yanto Store)
            // ==========================================
            4 => [
                [
                    'id'          => 4, // update existing
                    'nama'        => 'Bawang Merah 1 kg Besar Super',
                    'kategori'    => 'Sayuran',
                    'harga'       => 45000,
                    'stok'        => 300,
                    'deskripsi'   => "Bawang merah super siung besar berat 1 kg asli perkebunan Canduang Agam. Tekstur keras padat, kulit kering tipis mengkilap, dan aroma segar menusuk. Mohon chat admin jika memerlukan pesanan partai besar atau pengiriman cepat.",
                    'foto_produk' => 'uploads/products/1791406253_Bawang merah 5.jpeg',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 1.0, 'kerusakan' => 1.0, 'umur_simpan' => 0.8
                    ]
                ],
                [
                    'id'          => 5, // update existing
                    'nama'        => 'Bibit Bawang Merah Unggul Siap Tanam 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 40000,
                    'stok'        => 100,
                    'deskripsi'   => "Bibit bawang merah unggul disiapkan untuk siap tanam hasil seleksi petani Koto Laweh. Umbi tua berkualitas, mata tunas subur, dan adaptif terhadap iklim pegunungan. Mohon chat admin sebelum memesan untuk memastikan stok bibit.",
                    'foto_produk' => 'uploads/products/1791406766_Bawang merah 7.jpg',
                    'quality'     => [
                        'warna' => 1.0, 'tekstur' => 1.0, 'aroma' => 0.8, 'ukuran' => 0.8, 'kerusakan' => 1.0, 'umur_simpan' => 1.0
                    ]
                ],
                [
                    'id'          => 6, // update existing
                    'nama'        => 'Bawang Merah Segar Pilihan 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 43000,
                    'stok'        => 200,
                    'deskripsi'   => "Campuran bawang merah kecil dan bawang merah besar, harga terjangkau kualitas segar baru panen. Kondisi umbi bersih, wangi alami, dan rasa sedap. Mohon chat admin untuk memastikan stok masih tersedia.",
                    'foto_produk' => 'uploads/products/1791406903_Bawang merah 4.jpg',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 0.8, 'aroma' => 1.0, 'ukuran' => 0.6, 'kerusakan' => 0.8, 'umur_simpan' => 0.8
                    ]
                ],
                [
                    'id'          => 14,
                    'nama'        => 'Bawang Merah Ikat Daun Kering Asli Agam 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 47000,
                    'stok'        => 150,
                    'deskripsi'   => "Bawang merah ikatan tangkai tradisional khas petani lereng Agam. Melalui proses penjemuran bertingkat sehingga umbi kering tahan lama, tidak mudah bertunas saat disimpan di dapur, dan rasa bumbu lebih meresap.",
                    'foto_produk' => 'uploads/products/1771416310_Bawang gantung.webp',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 1.0, 'aroma' => 1.0, 'ukuran' => 0.8, 'kerusakan' => 1.0, 'umur_simpan' => 1.0
                    ]
                ],
                [
                    'id'          => 15,
                    'nama'        => 'Bawang Merah Siung Pilihan Siap Olah 1 kg',
                    'kategori'    => 'Sayuran',
                    'harga'       => 39000,
                    'stok'        => 220,
                    'deskripsi'   => "Bawang merah pilihan dengan kulit mudah dikupas, siung berisi padat, dan rasa pedas gurih alami khas sayuran pegunungan Canduang. Pilihan praktis dan favorit untuk keperluan warung makan, katering, dan rumah tangga.",
                    'foto_produk' => 'uploads/products/1770950024_Bawang merah 3.jpg',
                    'quality'     => [
                        'warna' => 0.8, 'tekstur' => 0.8, 'aroma' => 0.8, 'ukuran' => 0.8, 'kerusakan' => 0.8, 'umur_simpan' => 0.8
                    ]
                ],
            ],
        ];

        foreach ($productsByPetani as $userId => $items) {
            foreach ($items as $item) {
                $qualityData = $item['quality'];
                unset($item['quality']);

                $productId = $item['id'];

                if ($productId) {
                    // Update existing
                    DB::table('products')->where('id', $productId)->update([
                        'nama'        => $item['nama'],
                        'deskripsi'   => $item['deskripsi'],
                        'kategori'    => $item['kategori'],
                        'harga'       => $item['harga'],
                        'stok'        => $item['stok'],
                        'foto_produk' => $item['foto_produk'],
                        'updated_at'  => $now,
                    ]);
                } else {
                    // Insert new product
                    $productId = DB::table('products')->insertGetId([
                        'user_id'     => $userId,
                        'nama'        => $item['nama'],
                        'deskripsi'   => $item['deskripsi'],
                        'kategori'    => $item['kategori'],
                        'harga'       => $item['harga'],
                        'stok'        => $item['stok'],
                        'foto_produk' => $item['foto_produk'],
                        'avg_rating'  => 0,
                        'total_review'=> 0,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }

                // Upsert ProductQuality
                $existingQuality = DB::table('product_qualities')->where('product_id', $productId)->first();
                if ($existingQuality) {
                    DB::table('product_qualities')->where('product_id', $productId)->update([
                        'warna'       => $qualityData['warna'],
                        'tekstur'     => $qualityData['tekstur'],
                        'aroma'       => $qualityData['aroma'],
                        'ukuran'      => $qualityData['ukuran'],
                        'kerusakan'   => $qualityData['kerusakan'],
                        'umur_simpan' => $qualityData['umur_simpan'],
                        'updated_at'  => $now,
                    ]);
                } else {
                    DB::table('product_qualities')->insert([
                        'product_id'  => $productId,
                        'warna'       => $qualityData['warna'],
                        'tekstur'     => $qualityData['tekstur'],
                        'aroma'       => $qualityData['aroma'],
                        'ukuran'      => $qualityData['ukuran'],
                        'kerusakan'   => $qualityData['kerusakan'],
                        'umur_simpan' => $qualityData['umur_simpan'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }

                // Calculate Eligibility Certainty Factor
                $cfRes = $this->calculateCF($qualityData, $weights);

                // Upsert ProductEligibility
                $existingElig = DB::table('product_eligibilities')->where('product_id', $productId)->first();
                if ($existingElig) {
                    DB::table('product_eligibilities')->where('product_id', $productId)->update([
                        'cf'         => $cfRes['cf'],
                        'kategori'   => $cfRes['kategori'],
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('product_eligibilities')->insert([
                        'product_id' => $productId,
                        'cf'         => $cfRes['cf'],
                        'kategori'   => $cfRes['kategori'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
