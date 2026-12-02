@extends('layouts.auth')
@section('title', 'MAMI - Marketplace Bahan Pertanian Lokal')

@section('content')
<style>
  /* Penyesuaian layout agar presisi 100% sesuai desain Figma */
  body {
    background-color: #92CD84 !important;
  }
  body > header.bg-\[\#79BE63\],
  body > footer.bg-\[\#79BE63\] {
    display: none !important;
  }
  main.max-w-6xl {
    max-width: 100% !important;
    padding: 0 !important;
  }
</style>

@php
  // Autentikasi & Akun
  $user = session('backend_user');
  $role = $user['jenis_pengguna'] ?? null;

  if ($role === 'Petani') {
      $profileUrl = route('petani.profile');
  } elseif ($role === 'Pelanggan') {
      $profileUrl = route('pelanggan.profile');
  } else {
      $profileUrl = route('login');
  }

  // Keranjang
  $cartUrl = ($role === 'Pelanggan') ? route('cart') : '#';

  // Logo & Banner
  $logo = asset('pictures/Logo.png');
  $banners = [
      asset('pictures/Banner.jpg'),
      asset('pictures/Banner.jpg'),
  ];

  // UI state
  $q = request('q', '');

  // Helper Foto Produk
  $backendBase = rtrim(config('services.backend.base_url'), '/');

  $imgUrl = function ($p) use ($backendBase) {
      $raw = is_array($p)
          ? ($p['foto_produk'] ?? $p['image'] ?? $p['foto'] ?? $p['thumbnail'] ?? null)
          : ($p->foto_produk ?? $p->image ?? $p->foto ?? $p->thumbnail ?? null);

      if (!$raw) return null;
      if (preg_match('~^https?://~i', $raw)) return $raw;
      if (str_starts_with($raw, '/')) return $backendBase . $raw;
      return $backendBase . '/' . $raw;
  };
@endphp

<div class="min-h-screen bg-[#92CD84] text-slate-900 flex flex-col justify-between font-sans">

  {{-- CONTAINER KONTEN UTAMA --}}
  <div class="w-full max-w-4xl mx-auto px-4 md:px-6 pt-4 pb-10 flex-1">

    {{-- 1. TOP BAR / NAVBAR (Sesuai Desain Figma) --}}
    <div class="flex items-center gap-3 md:gap-4 py-2">
      {{-- Logo MAMI Melingkar --}}
      <a href="{{ route('products.index') }}" title="MAMI - Marapi Millenial" class="shrink-0 hover:opacity-90 transition">
        <img src="{{ $logo }}" alt="MAMI Logo" class="h-11 w-11 md:h-12 md:w-12 rounded-full object-contain drop-shadow-xs">
      </a>

      {{-- Search Bar Abu-Abu dengan Tombol Kaca Pembesar Hijau --}}
      <form action="{{ route('products.index') }}" method="GET" class="flex-1">
        <div class="relative flex items-center">
          <input
            type="text"
            name="q"
            value="{{ $q ?? '' }}"
            class="w-full h-9 md:h-10 rounded-lg bg-[#D9D9D9] border-none pl-3.5 pr-11 text-xs md:text-sm text-slate-900 placeholder:text-slate-600 outline-none focus:ring-1 focus:ring-emerald-700 transition"
            placeholder="Cari Produk"
          />
          <button
            type="submit"
            class="absolute right-1 top-1/2 -translate-y-1/2 h-7 w-8 md:h-8 md:w-9 rounded-md bg-[#83A77F] hover:bg-[#749970] flex items-center justify-center text-slate-800 transition"
            aria-label="Cari">
            <svg class="w-4 h-4 text-slate-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
          </button>
        </div>
      </form>

      {{-- Ikon Keranjang Belanja --}}
      <a href="{{ $cartUrl }}"
         class="shrink-0 p-1 text-slate-900 hover:opacity-75 transition"
         aria-label="Keranjang Belanja"
         title="Keranjang Belanja">
        <svg class="w-6 h-6 md:w-7 md:h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
        </svg>
      </a>

      {{-- Ikon Profil Pengguna (Dropdown Komponen) --}}
      <div class="shrink-0">
        @include('components.account-dropdown')
      </div>
    </div>

    {{-- Garis Pemisah Tipis Bawah Top Bar --}}
    <div class="border-b border-black/25 mt-2 mb-4"></div>


    {{-- 2. PROMO BANNER CAROUSEL (Sesuai Desain Figma) --}}
    <div class="relative w-full rounded-2xl overflow-hidden shadow-sm my-4 bg-slate-900">
      <img
        src="{{ $banners[0] }}"
        alt="Promo Banner MAMI"
        class="w-full h-36 sm:h-48 md:h-60 object-cover object-center block"
      />

      {{-- Tombol Navigasi Kiri (Lingkaran Putih seperti di Figma) --}}
      <button
        type="button"
        class="absolute left-2.5 top-1/2 -translate-y-1/2 h-7 w-7 md:h-8 md:w-8 rounded-full bg-white/95 shadow-md text-slate-800 flex items-center justify-center font-bold text-xs md:text-sm hover:scale-105 transition"
        aria-label="Banner Sebelumnya">
        ‹
      </button>

      {{-- Indikator Titik Paginasi di Bawah Tengah --}}
      <div class="absolute bottom-2.5 left-1/2 -translate-x-1/2 flex items-center gap-1.5">
        <span class="w-3 h-1.5 rounded-full bg-white shadow-xs"></span>
        <span class="w-1.5 h-1.5 rounded-full bg-white/60"></span>
        <span class="w-1.5 h-1.5 rounded-full bg-white/60"></span>
        <span class="w-1.5 h-1.5 rounded-full bg-white/60"></span>
      </div>
    </div>


    {{-- 3. WELCOME BACK TO MAMI (Sesuai Desain Figma) --}}
    <div class="my-5 text-center">
      <h1 class="text-sm md:text-base font-extrabold tracking-wider text-slate-900 uppercase">
        WELCOME BACK TO MAMI
      </h1>
      <div class="border-b border-black/25 mt-3"></div>
    </div>


    {{-- 4. PRODUK TERLARIS (Sesuai Desain Figma) --}}
    <div class="mb-7">
      <div class="flex items-center justify-between pb-1">
        <h2 class="text-sm md:text-base font-extrabold text-slate-900">
          Produk Terlaris
        </h2>
        <a href="{{ route('products.index') }}"
           class="text-xl md:text-2xl font-bold text-slate-900 hover:translate-x-1 transition flex items-center"
           title="Lihat Seluruh Produk">
          →
        </a>
      </div>
      <div class="border-b border-black/25 mb-4"></div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4">
        @forelse($topProducts->take(4) as $p)
          @php
            $img = $imgUrl($p) ?: asset('pictures/BawangMerah.png');
          @endphp
          <a href="{{ route('products.show', $p->id) }}"
             class="rounded-xl bg-[#77B77E] hover:bg-[#6fae76] transition p-2.5 md:p-3 flex flex-col justify-between group shadow-xs">
            <div>
              {{-- Gambar Produk --}}
              <div class="aspect-[4/3] w-full flex items-center justify-center overflow-hidden mb-2">
                <img
                  src="{{ $img }}"
                  class="h-full w-full object-contain group-hover:scale-105 transition duration-200"
                  alt="{{ $p->nama }}"
                  loading="lazy"
                  onerror="this.onerror=null; this.src='{{ asset('pictures/BawangMerah.png') }}';"
                />
              </div>

              {{-- Nama Produk --}}
              <div class="text-[11px] md:text-xs font-bold text-slate-900 leading-snug line-clamp-2 mb-1" title="{{ $p->nama }}">
                {{ $p->nama }}
              </div>

              {{-- Harga Produk (Merah Tebal) --}}
              <div class="text-xs md:text-sm font-black text-red-600 mb-1.5">
                Rp. {{ number_format((int)$p->harga, 0, ',', '.') }}
              </div>
            </div>

            {{-- Rating Bintang & Jumlah Terjual --}}
            <div class="flex items-center justify-between text-[10px] md:text-[11px] text-slate-900 pt-0.5">
              <div class="flex items-center gap-1 font-bold">
                <span class="text-yellow-400">★</span>
                <span>{{ number_format((float)($p->avg_rating ?: 4.9), 1, ',', '.') }}</span>
              </div>
              <div class="text-slate-700 font-medium">
                {{ $p->total_review > 0 ? (int)$p->total_review . 'rb+ terjual' : '10rb+ terjual' }}
              </div>
            </div>
          </a>
        @empty
          <div class="col-span-2 md:col-span-4 text-center py-6 text-xs text-slate-700">
            Produk terlaris belum tersedia.
          </div>
        @endforelse
      </div>
    </div>


    {{-- 5. REKOMENDASI (Sesuai Desain Figma) --}}
    <div class="mb-10">
      <div class="text-center pb-1">
        <h2 class="text-sm md:text-base font-extrabold text-slate-900">
          Rekomendasi
        </h2>
      </div>
      <div class="border-b border-black/25 mb-4"></div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4">
        @forelse($recommended as $p)
          @php
            $img = $imgUrl($p) ?: asset('pictures/BawangMerah.png');
          @endphp
          <a href="{{ route('products.show', $p->id) }}"
             class="rounded-xl bg-[#77B77E] hover:bg-[#6fae76] transition p-2.5 md:p-3 flex flex-col justify-between group shadow-xs">
            <div>
              {{-- Gambar Produk --}}
              <div class="aspect-[4/3] w-full flex items-center justify-center overflow-hidden mb-2">
                <img
                  src="{{ $img }}"
                  class="h-full w-full object-contain group-hover:scale-105 transition duration-200"
                  alt="{{ $p->nama }}"
                  loading="lazy"
                  onerror="this.onerror=null; this.src='{{ asset('pictures/BawangMerah.png') }}';"
                />
              </div>

              {{-- Nama Produk --}}
              <div class="text-[11px] md:text-xs font-bold text-slate-900 leading-snug line-clamp-2 mb-1" title="{{ $p->nama }}">
                {{ $p->nama }}
              </div>

              {{-- Harga Produk (Merah Tebal) --}}
              <div class="text-xs md:text-sm font-black text-red-600 mb-1.5">
                Rp. {{ number_format((int)$p->harga, 0, ',', '.') }}
              </div>
            </div>

            {{-- Rating Bintang & Jumlah Terjual --}}
            <div class="flex items-center justify-between text-[10px] md:text-[11px] text-slate-900 pt-0.5">
              <div class="flex items-center gap-1 font-bold">
                <span class="text-yellow-400">★</span>
                <span>{{ number_format((float)($p->avg_rating ?: 4.9), 1, ',', '.') }}</span>
              </div>
              <div class="text-slate-700 font-medium">
                {{ $p->total_review > 0 ? (int)$p->total_review . 'rb+ terjual' : '10rb+ terjual' }}
              </div>
            </div>
          </a>
        @empty
          <div class="col-span-2 md:col-span-4 text-center py-6 text-xs text-slate-700">
            Rekomendasi belum tersedia.
          </div>
        @endforelse
      </div>
    </div>

  </div>
</div>
@endsection
