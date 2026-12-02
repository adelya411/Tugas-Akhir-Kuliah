@extends('layouts.auth')
@section('title', 'MAMI - Chat Driver')

@section('content')
<div class="mx-auto max-w-md md:max-w-4xl">

  {{-- Header mini --}}
  <div class="flex items-center justify-between">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-12 w-12 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-10 w-10 object-contain">
    </a>
    <div class="flex items-center gap-2">
      <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" title="Keranjang">🛒</a>
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  <div class="mt-3 text-[12px] font-extrabold">Chat Driver</div>

  {{-- Bar driver (back + nama + online) --}}
  <div class="mt-2 rounded-md bg-white/35 border border-black/10 px-3 py-2 flex items-center gap-2">
    <a href="{{ url()->previous() }}"
       class="h-7 w-7 rounded-full bg-white/60 border border-black/10 grid place-items-center">
      ‹
    </a>

    <div>
      <div class="text-[11px] font-extrabold">{{ $driver['name'] }}</div>
      <div class="text-[10px] text-black/60 flex items-center gap-2">
        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
        {{ $driver['status'] }}
      </div>
    </div>
  </div>

  {{-- Chat area --}}
  <div class="mt-2 rounded-md bg-[#CFFFD1]/60 border border-black/10 overflow-hidden">
    {{-- label Today --}}
    <div class="py-3 flex justify-center">
      <span class="px-6 py-1 rounded-full bg-white/60 text-[10px] font-bold text-black/60">
        Today
      </span>
    </div>

    {{-- messages --}}
    <div class="px-3 pb-4 space-y-4">
      @foreach($messages as $m)
        @if($m['from'] === 'driver')
          {{-- left bubble --}}
          <div class="flex justify-start">
            <div class="max-w-[75%] rounded-2xl rounded-tl-md bg-white/80 border border-black/10 px-3 py-2">
              <div class="text-[10px] leading-relaxed whitespace-pre-line text-black/80">
                {{ $m['text'] }}
              </div>
              <div class="mt-1 text-[9px] text-black/50">{{ $m['time'] }}</div>
            </div>
          </div>
        @else
          {{-- right bubble --}}
          <div class="flex justify-end">
            <div class="max-w-[75%] rounded-2xl rounded-tr-md bg-white/80 border border-black/10 px-3 py-2 text-right">
              <div class="text-[10px] leading-relaxed whitespace-pre-line text-black/80">
                {{ $m['text'] }}
              </div>
              <div class="mt-1 text-[9px] text-black/50 flex items-center justify-end gap-1">
                {{ $m['time'] }} <span class="text-emerald-600">✓✓</span>
              </div>
            </div>
          </div>
        @endif
      @endforeach
    </div>

    {{-- input --}}
    <div class="border-t border-black/10 bg-white/60 px-3 py-2 flex items-center gap-2">
      <input
        class="flex-1 h-9 rounded-md bg-white/80 border border-black/10 px-3 text-[10px] outline-none"
        placeholder="Kirim Pesan"
      >
      <button type="button"
        class="h-9 w-10 rounded-md bg-white/80 border border-black/10 grid place-items-center"
        aria-label="Kirim">
        ✉
      </button>
    </div>
  </div>

</div>
@endsection
