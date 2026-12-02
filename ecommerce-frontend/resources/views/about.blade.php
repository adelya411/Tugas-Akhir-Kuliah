@extends('layouts.guest')
@section('title', 'MAMI - Tentang Kami')

@section('content')
<section class="rounded-2xl bg-[#B7DDB0] px-6 md:px-10 py-8 md:py-12 shadow-sm">

  {{-- Judul Halaman --}}
  <h1 class="text-xl md:text-2xl font-extrabold text-slate-900 mb-4">
    Tentang Kami
  </h1>

  {{-- Paragraf Pertama --}}
  <p class="text-[12px] md:text-sm leading-relaxed text-slate-900 max-w-2xl">
    MAMI adalah marketplace inovatif yang berfokus pada jual beli bahan pertanian lokal.
    Dengan produk yang dijual dipetik langsung dari kebun. Mempunyai kualitas terbaik untuk dijual.
    Produk yang ditanam, dirawat, dan dipanen dengan baik, dipilih dengan baik.
  </p>

  {{-- Galeri Gambar --}}
  <div class="mt-7 flex flex-col md:flex-row items-center justify-center gap-5">
    <img
      src="{{ asset('pictures/Bawangmerah2.jpg') }}"
      alt="Petani Mengolah Tanah"
      class="w-full max-w-xs rounded-xl object-cover shadow-md border border-black/10 aspect-[4/3]"
    />
    <img
      src="{{ asset('pictures/Bawangmerah3.jpg') }}"
      alt="Panen Cabai"
      class="w-full max-w-xs rounded-xl object-cover shadow-md border border-black/10 aspect-[4/3]"
    />
  </div>

  {{-- Paragraf Kedua --}}
  <p class="mt-7 text-[12px] md:text-sm leading-relaxed text-slate-900 max-w-2xl">
    MAMI dibuat untuk melakukan transaksi lebih mudah dan praktis antara penjual dan pembeli.
    Dirancang untuk mendukung peningkatan penjualan hasil pertanian lokal.
    Dengan memanfaatkan teknologi, MAMI memberikan pengalaman jual beli yang efisien
    melalui fitur-fitur seperti pencarian produk yang cerdas, sistem pembayaran yang aman,
    serta layanan pengiriman yang andal. Kami juga mendukung komunitas pengguna dengan
    program edukasi mengenai pengolahan bahan.
  </p>

</section>
@endsection
