@extends('layouts.auth')
@section('title', 'MAMI - Chat Seller')

@section('content')
<div class="mx-auto max-w-md md:max-w-6xl">

  {{-- Header mini (logo + icons) --}}
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-2">
      <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-11 w-11 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
        <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-9 w-9 object-contain">
      </a>
    </div>

    <div class="flex items-center gap-2">
      <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" title="Keranjang">🛒</a>
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  <div class="mt-3 text-[12px] font-extrabold">Chat Seller</div>

  {{-- Chat Layout --}}
  <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">

    {{-- LEFT: list chat --}}
    <div class="md:col-span-1 rounded-lg bg-mami-card/40 border border-black/10 overflow-hidden">
      <div class="p-2">
        <div class="relative">
          <input
            class="w-full h-9 rounded-md bg-white/50 border border-black/10 pl-3 pr-10 text-[11px] outline-none"
            placeholder="Cari Nama"
          />
          <div class="absolute right-2 top-1/2 -translate-y-1/2 h-7 w-8 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[12px]">
            🔍
          </div>
        </div>
      </div>

      <div class="h-px bg-black/10"></div>

      <div class="max-h-[420px] overflow-auto">
        @foreach($threads as $t)
          <button type="button"
            class="w-full text-left p-3 flex items-center gap-3 border-b border-black/10
                   {{ $t['active'] ? 'bg-white/40' : 'bg-transparent' }}">
            <div class="h-11 w-11 rounded-full bg-white/60 border border-black/10 overflow-hidden grid place-items-center">
              <img src="{{ $t['avatar'] }}" alt="{{ $t['name'] }}" class="h-9 w-9 object-contain">
            </div>

            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between">
                <div class="text-[11px] font-extrabold truncate">{{ $t['name'] }}</div>
                <div class="text-[10px] text-black/60">{{ $t['time'] }}</div>
              </div>
              <div class="text-[10px] text-black/60 truncate">{{ $t['preview'] }}</div>
            </div>
          </button>
        @endforeach
      </div>
    </div>

    {{-- RIGHT: chat area --}}
    <div class="md:col-span-2 rounded-lg bg-mami-card/40 border border-black/10 overflow-hidden flex flex-col">

      {{-- chat header --}}
      <div class="p-3 bg-white/30 border-b border-black/10">
        <div class="text-[12px] font-extrabold">{{ $seller['name'] }}</div>
        <div class="text-[10px] text-green-700 font-bold">● {{ $seller['status'] }}</div>
      </div>

      {{-- messages --}}
      <div class="flex-1 p-4 space-y-3 bg-[#c7ffbf]/40">
        <div class="flex justify-center">
          <span class="px-3 py-1 rounded-full bg-white/60 border border-black/10 text-[10px] text-black/70">
            Today
          </span>
        </div>

        @foreach($messages as $m)
          @if($m['from'] === 'seller')
            <div class="flex justify-start">
              <div class="max-w-[75%] rounded-2xl rounded-tl-md bg-white/70 border border-black/10 px-4 py-2">
                <div class="text-[11px] text-black/80 leading-relaxed">{{ $m['text'] }}</div>
                <div class="mt-1 text-right text-[9px] text-black/50">{{ $m['time'] }}</div>
              </div>
            </div>
          @else
            <div class="flex justify-end">
              <div class="max-w-[75%] rounded-2xl rounded-tr-md bg-white/70 border border-black/10 px-4 py-2">
                <div class="text-[11px] text-black/80 leading-relaxed">{{ $m['text'] }}</div>
                <div class="mt-1 text-right text-[9px] text-black/50">{{ $m['time'] }}</div>
              </div>
            </div>
          @endif
        @endforeach
      </div>

      {{-- input --}}
      <div class="p-3 bg-white/30 border-t border-black/10">
        <div class="flex items-center gap-2">
          <input
            class="flex-1 h-9 rounded-md bg-white/70 border border-black/10 px-3 text-[11px] outline-none"
            placeholder="Kirim Pesan"
          />
          <button type="button"
            class="h-9 w-10 rounded-md bg-white/80 border border-black/10 grid place-items-center">
            ✉
          </button>
        </div>
      </div>

    </div>
  </div>

</div>
@endsection
