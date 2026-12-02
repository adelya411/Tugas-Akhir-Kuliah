@extends('layouts.guest')
@section('title', 'MAMI - Beranda')

@section('content')
<div class="space-y-6">

  {{-- ===== CARD 1: MAMI SHOPPING SALE ===== --}}
  <section class="rounded-2xl bg-[#B7DDB0] px-6 md:px-10 py-8 md:py-12 shadow-sm overflow-hidden">
    <div class="flex flex-col md:flex-row items-center gap-6 md:gap-10">

      {{-- Teks Kiri --}}
      <div class="flex-1 text-center md:text-left">
        <h1 class="text-xl md:text-2xl font-extrabold tracking-wide text-slate-900 leading-tight">
          MAMI<br>SHOPPING SALE
        </h1>

        <p class="mt-3 text-[12px] md:text-sm leading-relaxed text-slate-800 max-w-xs mx-auto md:mx-0">
          Berasal dari bahan pertanian lokal, yang langsung dipetik dari kebun petani,
          dan memiliki bahan dan produk yang masih segar
        </p>

        <a href="{{ route('products.index') }}"
           class="mt-5 inline-flex items-center justify-center rounded-lg bg-[#3A7A2F] px-6 py-2 text-[12px] font-bold text-white hover:bg-[#2e6325] transition shadow-sm">
          Belanja
        </a>
      </div>

      {{-- Gambar Kanan --}}
      <div class="flex-1 flex justify-center md:justify-end">
        <img src="{{ asset('pictures/BawangMerah.png') }}"
             alt="Produk Segar MAMI"
             class="w-48 md:w-64 h-auto drop-shadow-md object-contain">
      </div>
    </div>
  </section>


  {{-- ===== CARD 2: TENTANG KAMI ===== --}}
  <section class="rounded-2xl bg-[#E5F3E4] px-6 md:px-10 py-8 md:py-12 shadow-sm overflow-hidden">
    <div class="flex flex-col md:flex-row items-center gap-6 md:gap-10">

      {{-- Gambar Kiri --}}
      <div class="flex-shrink-0 flex justify-center">
        <img src="{{ asset('pictures/Petani.png') }}"
             alt="Petani MAMI"
             class="w-40 md:w-52 h-auto object-contain drop-shadow-sm">
      </div>

      {{-- Teks Kanan --}}
      <div class="flex-1 text-center md:text-left">
        <h2 class="text-lg md:text-xl font-extrabold text-slate-900">
          Tentang<br>Kami
        </h2>

        <p class="mt-3 text-[12px] md:text-sm leading-relaxed text-slate-700 max-w-sm mx-auto md:mx-0">
          MAMI adalah marketplace inovatif yang berfokus pada jual beli bahan pertanian lokal.
          Dengan produk yang dijual dipetik langsung dari kebun. Mempunyai kualitas terbaik.
        </p>

        <a href="{{ route('about') }}"
           class="mt-5 inline-flex items-center justify-center rounded-lg bg-[#3A7A2F] px-6 py-2 text-[12px] font-bold text-white hover:bg-[#2e6325] transition shadow-sm">
          Lihat
        </a>
      </div>
    </div>
  </section>

</div>
@endsection
