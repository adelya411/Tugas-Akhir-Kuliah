@extends('layouts.auth')
@section('title','Produk')

@section('content')
<div class="max-w-6xl mx-auto p-4">
  <h1 class="text-lg font-extrabold mb-4">Daftar Produk</h1>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    @forelse($products as $p)
      @php
        $img = $p->foto_produk
            ? route('product.image', ['path' => $p->foto_produk])
            : asset('pictures/placeholder.png');
      @endphp

      <a href="{{ route('product.show', $p->id) }}" class="rounded-lg border border-black/10 bg-white/30 p-3 block">
        <img src="{{ $img }}" class="h-32 w-full object-contain" alt="{{ $p->nama }}">
        <div class="mt-2 text-sm font-bold line-clamp-2">{{ $p->nama }}</div>
        <div class="mt-1 text-xs font-extrabold text-red-700">
          Rp {{ number_format((int)$p->harga,0,',','.') }}
        </div>
      </a>
    @empty
      <div class="col-span-2 md:col-span-4 text-sm text-black/70">Belum ada produk.</div>
    @endforelse
  </div>

  <div class="mt-4">
    {{ $products->links() }}
  </div>
</div>
@endsection
