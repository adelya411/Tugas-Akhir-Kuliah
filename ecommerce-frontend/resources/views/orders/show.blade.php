@extends('_layouts.auth')
@section('title', 'MAMI - History Pesanan')

@php
  $isDone = $order->status === 'selesai';
  $statusText = $isDone ? 'Selesai' : 'Pesanan Sedang Diproses';
  $statusClass = $isDone ? 'text-emerald-700' : 'text-red-600';
  $isStepActive = fn($i) => $i <= $activeStep;

  $firstItem = $order->items->first();
  $store = $firstItem?->product?->user?->store;
  $storeName = $store?->nama_toko ?? 'Toko';

  $imgUrl = function ($path) {
      if (!$path) return asset('pictures/default.png');
      return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
          ? $path
          : asset($path);
  };
@endphp

@section('content')
<div class="mx-auto max-w-md md:max-w-4xl">

  <div class="flex items-center justify-between">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-12 w-12 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-10 w-10 object-contain">
    </a>
    <div class="flex items-center gap-2">
      <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" title="Keranjang">🛒</a>
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 flex items-center justify-between text-[10px]">
    <a href="{{ route('orders') }}" class="inline-flex items-center gap-2 font-bold">
      <span class="h-7 w-7 rounded-full bg-white/60 border border-black/10 grid place-items-center">‹</span>
      Kembali
    </a>

    <div class="font-bold text-black/70">
      No. Pesanan <span class="font-extrabold">#{{ $order->id }}</span> |
      <span class="font-extrabold {{ $statusClass }}">{{ $statusText }}</span>
    </div>
  </div>

  <div class="mt-3 rounded-md bg-white/35 border border-black/10 p-3">
    <div class="text-[10px] text-black/70 font-bold">{{ $storeName }}</div>

    <div class="mt-3 grid grid-cols-4 gap-2">
      @foreach($progress as $idx => $p)
        @php $i = $idx + 1; @endphp
        <div class="text-center">
          <div class="flex items-center justify-center">
            <div class="h-4 w-4 rounded-full border border-black/20 {{ $isStepActive($i) ? 'bg-emerald-500' : 'bg-white/60' }}"></div>
            @if($i < 4)
              <div class="h-[2px] w-full mx-1 {{ $isStepActive($i+1) ? 'bg-emerald-500' : 'bg-black/20' }}"></div>
            @endif
          </div>
          <div class="mt-2 text-[9px] font-bold">{{ $p['label'] }}</div>
          <div class="text-[9px] text-black/60">{{ $p['time'] }}</div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="mt-3 rounded-md bg-white/35 border border-black/10 overflow-hidden">
    <div class="px-3 py-2 border-b border-black/10 text-[11px] font-extrabold">Rincian Pesanan</div>

    <div class="divide-y divide-black/10">
      @foreach($order->items as $it)
        @php
          $p = $it->product;
          $rowTotal = $it->price * $it->qty;
        @endphp

        <div class="px-3 py-3 grid grid-cols-12 gap-2 items-center">
          <div class="col-span-6 flex items-center gap-3">
            <div class="h-10 w-14 rounded-md bg-white/40 border border-black/10 overflow-hidden grid place-items-center">
              <img src="{{ $imgUrl($p?->foto_produk) }}" alt="{{ $p?->nama ?? 'Produk' }}" class="w-full h-full object-contain">
            </div>
            <div class="text-[10px] font-bold leading-snug">
              {{ $p?->nama ?? '-' }}
            </div>
          </div>

          <div class="col-span-2 text-center text-[10px] font-bold">
            Rp. {{ number_format($it->price,0,',','.') }}
          </div>

          <div class="col-span-2 text-center text-[10px] font-bold">
            {{ $it->qty }}
          </div>

          <div class="col-span-2 text-right text-[10px] font-extrabold text-red-700">
            Rp. {{ number_format($rowTotal,0,',','.') }}
          </div>
        </div>
      @endforeach
    </div>

    <div class="px-3 py-3 border-t border-black/10 text-[10px]">
      <div class="grid grid-cols-2 gap-2">
        <div class="text-right text-black/70">Subtotal Pesanan :</div>
        <div class="text-right font-bold">Rp. {{ number_format($order->subtotal,0,',','.') }}</div>

        <div class="text-right text-black/70">Subtotal Pengiriman :</div>
        <div class="text-right font-bold">Rp. {{ number_format($order->shipping_cost,0,',','.') }}</div>

        <div class="text-right text-black/70">Total Pembayaran :</div>
        <div class="text-right font-extrabold text-red-700 text-[12px]">Rp. {{ number_format($order->total,0,',','.') }}</div>

        <div class="text-right text-black/70">Metode Pembayaran :</div>
        <div class="text-right font-bold">
          {{ $order->payment_method }} @if($order->bank) ({{ $order->bank }}) @endif
        </div>

        <div class="text-right text-black/70">Waktu Pesanan :</div>
        <div class="text-right font-bold">{{ optional($order->created_at)->format('d M Y H:i') }}</div>

        @if($order->shipping_service)
          <div class="text-right text-black/70">Kurir :</div>
          <div class="text-right font-bold">{{ $order->shipping_service }}</div>
        @endif

        @if($order->note)
          <div class="text-right text-black/70">Catatan :</div>
          <div class="text-right font-bold">{{ $order->note }}</div>
        @endif
      </div>
    </div>
  </div>

</div>
@endsection

