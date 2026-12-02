@extends('layouts.auth')
@section('title', 'MAMI - Toko')

@section('content')
<div class="mx-auto max-w-md md:max-w-6xl">

  {{-- Top Search Bar --}}
  <div class="flex items-center gap-2">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-11 w-11 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-9 w-9 object-contain">
    </a>

    <div class="flex-1">
      <div class="relative">
        <input
          class="w-full h-11 rounded-md bg-white/25 border border-black/10 pl-3 pr-12 text-sm outline-none placeholder:text-black/60"
          placeholder="Cari Produk"
        />
        <button type="button"
          class="absolute right-2 top-1/2 -translate-y-1/2 h-8 w-9 rounded-md bg-white/40 border border-black/10 grid place-items-center">
          🔍
        </button>
      </div>
    </div>

    <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" aria-label="Keranjang" title="Keranjang">🛒</a>
    @include('components.account-dropdown')
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  {{-- Store Header --}}
  <div class="mt-4 rounded-lg bg-mami-card/50 border border-black/10 p-4">
    <div class="flex items-center gap-4">
      <div class="h-16 w-16 rounded-full bg-white/60 border border-black/10 overflow-hidden grid place-items-center">
        <img src="{{ $store['avatar'] }}" alt="{{ $store['name'] }}" class="h-14 w-14 object-contain">
      </div>

      <div class="flex-1">
        <div class="text-[13px] font-extrabold tracking-wide">{{ $store['name'] }}</div>
        <div class="mt-1 text-[10px] text-black/70">{{ $store['active'] }}</div>
        <div class="mt-1 text-[10px] text-black/70">{{ $store['location_1'] }}, {{ $store['location_2'] }}</div>
        <div class="mt-1 text-[10px] text-black/70">{{ $store['followers'] }}</div>
        <div class="mt-1 text-[10px] text-black/80 flex items-center gap-1">
          ⭐ <span class="font-bold">{{ $store['rating'] }}</span>
        </div>
      </div>

      <div class="flex flex-col gap-2">
        <button type="button" class="h-9 w-32 rounded-md bg-red-600 text-white text-[11px] font-extrabold">
          + Ikuti
        </button>
        <button type="button" class="h-9 w-32 rounded-md bg-white/70 border border-black/20 text-[11px] font-extrabold">
          Chat sekarang
        </button>
      </div>
    </div>
  </div>

  <div class="mt-4 h-px bg-black/20"></div>

  {{-- Filter --}}
  <div class="mt-3 flex items-center gap-2 text-[11px]">
    <span class="text-black/70 mr-1">Urutkan</span>

    <button type="button" class="px-3 py-1 rounded-md bg-white/20 border border-black/10 font-bold">Terkait</button>
    <button type="button" class="px-3 py-1 rounded-md bg-white/10 border border-black/10 font-bold">Terlaris</button>
    <button type="button" class="px-3 py-1 rounded-md bg-white/10 border border-black/10 font-bold">Terbaru</button>

    <div class="ml-auto">
      <select class="h-8 rounded-md bg-white/70 border border-black/20 px-3 pr-8 text-[11px] font-bold outline-none">
        <option value="">Harga</option>
        <option value="desc">Harga : tinggi ke rendah</option>
        <option value="asc">Harga : rendah ke tinggi</option>
      </select>
    </div>
  </div>

  {{-- Products Grid --}}
  <div class="mt-4 grid grid-cols-4 gap-3">
    @foreach($products as $p)
      <a href="{{ route('products.show', $p['id']) }}" class="block">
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
            <div class="flex items-center gap-1">⭐ <span class="font-bold">{{ $p['rating'] }}</span></div>
            <div>{{ $p['sold'] }}</div>
          </div>
        </div>
      </a>
    @endforeach
  </div>

</div>
@endsection
