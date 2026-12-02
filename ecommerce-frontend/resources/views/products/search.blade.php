@extends('layouts.auth')
@section('title', 'MAMI - Hasil Pencarian')

@section('content')
@php
  $q = request('q', 'Bawang merah');

  // dummy data
  $items = collect(range(1, 16))->map(fn($i) => [
    'name' => 'Bawang Merah Jumbo 1kg',
    'price' => 15000,
    'rating' => 4.8,
    'sold' => '10rb+ terjual',
    'img' => asset('pictures/bawang.png'), // ganti sesuai aset kamu
  ]);
@endphp

<div class="mx-auto max-w-md md:max-w-6xl">

  {{-- Top Search Bar (mirip desain) --}}
  <div class="flex items-center gap-2">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-11 w-11 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-9 w-9 object-contain">
    </a>

    <form action="{{ route('products.search') }}" method="GET" class="flex-1">
      <div class="relative">
        <input
          name="q"
          value="{{ $q }}"
          class="w-full h-11 rounded-md bg-white/25 border border-black/10 pl-3 pr-12 text-sm outline-none placeholder:text-black/60"
          placeholder="Cari Produk"
        />
        <button type="submit"
          class="absolute right-2 top-1/2 -translate-y-1/2 h-8 w-9 rounded-md bg-white/40 border border-black/10 grid place-items-center">
          🔍
        </button>
      </div>
    </form>

    <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" aria-label="Keranjang" title="Keranjang">🛒</a>
    @include('components.account-dropdown')
  </div>

  {{-- line --}}
  <div class="mt-3 h-px bg-black/20"></div>

  {{-- hasil pencarian --}}
  <div class="mt-2 text-[12px]">
    <span class="text-black/80">🔎 Hasil pencarian</span>
    <span class="text-orange-600 font-extrabold">"{{ $q }}"</span>
  </div>

  {{-- filter bar --}}
  <div class="mt-3 flex items-center gap-2 text-[11px]">
    <span class="text-black/70 mr-1">Urutkan</span>

    <button type="button" class="px-3 py-1 rounded-md bg-white/20 border border-black/10 font-bold">Terkait</button>
    <button type="button" class="px-3 py-1 rounded-md bg-white/10 border border-black/10 font-bold">Terlaris</button>
    <button type="button" class="px-3 py-1 rounded-md bg-white/10 border border-black/10 font-bold">Terbaru</button>

    {{-- Dropdown harga --}}
    <div class="ml-auto relative">
      <select
        class="h-8 rounded-md bg-white/70 border border-black/20 px-3 pr-8 text-[11px] font-bold outline-none"
        name="sort_price"
      >
        <option value="">Harga</option>
        <option value="desc">Harga : Harga tinggi ke rendah</option>
        <option value="asc">Harga : Harga rendah ke tinggi</option>
      </select>
    </div>
  </div>

  {{-- grid produk --}}
  <div class="mt-4 grid grid-cols-4 gap-3">
    @foreach($items as $p)
      <div class="rounded-lg bg-mami-card/60 border border-black/10 p-2 shadow-sm">
        <div class="aspect-[4/3] rounded-md bg-white/30 border border-black/10 overflow-hidden grid place-items-center">
          <img src="{{ $p['img'] }}" alt="{{ $p['name'] }}" class="w-full h-full object-contain">
        </div>

        <div class="mt-2 text-[10px] font-bold leading-snug">
          {{ $p['name'] }}
        </div>

        <div class="mt-1 text-[11px] font-extrabold text-red-700">
          Rp. {{ number_format($p['price'], 0, ',', '.') }}
        </div>

        <div class="mt-1 flex items-center justify-between text-[9px] text-black/70">
          <div class="flex items-center gap-1">
            ⭐ <span class="font-bold">{{ $p['rating'] }}</span>
          </div>
          <div>{{ $p['sold'] }}</div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- footer strip (sesuai tone desain) --}}
  <div class="mt-8 rounded-md bg-mami-bg2 border border-black/10 py-6 text-center text-white">
    <div class="text-sm font-extrabold tracking-wide">MAMI</div>
    <div class="text-[11px] opacity-90">Marketplace jual beli bahan pertanian lokal</div>
  </div>
</div>
@endsection
