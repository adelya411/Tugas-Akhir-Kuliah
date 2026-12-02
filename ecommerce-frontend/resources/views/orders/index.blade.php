@extends('layouts.auth')
@section('title', 'MAMI - Pesanan Saya')

@php
  // --- Header account link (session-based) ---
  $isLoggedIn = session()->has('backend_token');
  $user = session('backend_user');
  $role = is_array($user) ? ($user['jenis_pengguna'] ?? null) : null;

  $accountRoute = 'login.show';
  if ($isLoggedIn) {
      $accountRoute = ($role === 'Petani') ? 'petani.profile' : 'pelanggan.profile';
      // ⬆️ kalau route pelanggan kamu beda, ganti 'pelanggan.profile' sesuai project kamu
  }

  // --- Tabs ---
  $tabs = [
    'semua' => 'Semua',
    'proses' => 'Proses',
    'dikirim' => 'Sedang dikirim',
    'selesai' => 'Selesai',
  ];

  $statusLabel = [
    'proses' => 'PROSES',
    'dikirim' => 'DIKIRIM',
    'selesai' => 'SELESAI',
  ];

  $statusColor = [
    'proses' => 'text-red-600',
    'dikirim' => 'text-red-600',
    'selesai' => 'text-red-600',
  ];

  // helper: foto bisa URL penuh atau path lokal
    $imgUrl = function ($path) {
        if (!$path) return asset('pictures/default.png');

        // kalau sudah full URL
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        // ubah \ jadi /
        $path = str_replace('\\', '/', $path);

        //backend
        return 'http://localhost:8084/' . ltrim($path, '/');
    };

  // helper: aman ambil value array (hindari undefined index)
  $aval = function ($arr, $key, $default = null) {
      return (is_array($arr) && array_key_exists($key, $arr)) ? $arr[$key] : $default;
  };
@endphp

@if(session('success'))
    <div class="mb-4 rounded-xl border border-green-200 bg-green-50 p-3 text-[12px] text-green-700 font-bold">
        {{ session('success') }}
    </div>
@endif

@section('content')
<div class="mx-auto max-w-md md:max-w-6xl">

  {{-- Header mini --}}
  <div class="flex items-center justify-between">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-12 w-12 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-10 w-10 object-contain">
    </a>

    <div class="flex items-center gap-2">
      <a href="{{ route('cart') }}"
         class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center"
         title="Keranjang">
        🛒
      </a>

      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  {{-- Optional error dari controller --}}
  @if(!empty($error))
    <div class="mt-4 rounded-md bg-red-100 border border-red-200 p-3 text-[11px] text-red-700">
      {{ $error }}
    </div>
  @endif

  {{-- Tabs --}}
  {{-- <section class="mt-4">
    <div class="rounded-md bg-white/35 border border-black/10">
      <div class="flex items-center justify-center gap-6 px-3 py-3 text-[11px] font-bold">
        @foreach($tabs as $key => $label)
          <a href="{{ route('orders', ['tab' => $key]) }}"
             class="{{ ($tab ?? 'semua') === $key ? 'underline underline-offset-8 decoration-2' : 'text-black/70 hover:underline' }}">
            {{ $label }}
          </a>
        @endforeach
      </div>
    </div> --}}

    {{-- Orders list --}}
    <div class="mt-4 space-y-4">
      @forelse($orders as $o)
        @php
          // $o dari backend Go (ARRAY)
          $status = $aval($o, 'status', 'proses');
          $storeName = $aval($o, 'store_name', 'Toko');
          $storeId = (int) $aval($o, 'store_id', 0);

          $items = $aval($o, 'items', []);
          $totalItems = 0;

          foreach ($items as $itTmp) {
              $totalItems += (int) $aval($itTmp, 'qty', 0);
          }

          $totalPrice = (int) $aval($o, 'total_price', 0);
          $orderId = $aval($o, 'id', $aval($o, 'order_id', null));
        @endphp

        <div class="rounded-md bg-white/35 border border-black/10 overflow-hidden">
          {{-- header order --}}
          <div class="px-3 py-2 border-b border-black/10 flex items-center gap-2">
            <div class="text-[11px] font-extrabold">{{ $storeName }}</div>

            @if($storeId)
              <a href="{{ route('chat.seller', $storeId) }}"
                 class="h-7 px-3 rounded-md bg-white/70 border border-black/20 text-[10px] font-bold grid place-items-center">
                Chat seller
              </a>

              <a href="{{ route('store.show', $storeId) }}"
                 class="h-7 px-3 rounded-md bg-white/70 border border-black/20 text-[10px] font-bold grid place-items-center">
                Lihat Toko
              </a>
            @endif

            <div class="flex-1"></div>

            <div class="text-[10px] font-extrabold {{ $statusColor[$status] ?? 'text-red-600' }}">
              {{ $statusLabel[$status] ?? strtoupper($status) }}
            </div>
          </div>

          {{-- items --}}
          <div class="divide-y divide-black/10">
            @forelse($items as $it)
              @php
                $name = $aval($it, 'name', '-');
                $qty = (int) $aval($it, 'qty', 0);
                $price = (int) $aval($it, 'price', 0);
                $img = $aval($it, 'img', null);

                // dd($img);
              @endphp

              <div class="px-3 py-3 flex items-center gap-3">
                <div class="h-12 w-16 rounded-md bg-white/40 border border-black/10 overflow-hidden grid place-items-center">
                  <img src="{{ $imgUrl($img) }}" alt="{{ $name }}" class="w-full h-full object-contain">
                </div>

                <div class="flex-1">
                  <div class="text-[10px] font-bold leading-snug">
                    {{ $name }}
                  </div>
                </div>

                <div class="text-[10px] text-black/70 font-bold">x{{ $qty }}</div>

                <div class="flex-1"></div>

                <div class="text-[10px] font-bold">
                  Rp. {{ number_format($price,0,',','.') }}
                </div>
              </div>
            @empty
              <div class="px-3 py-3 text-[11px] text-black/70">
                Item pesanan tidak ditemukan.
              </div>
            @endforelse
          </div>

          {{-- footer --}}
          <div class="px-3 py-3 border-t border-black/10 flex items-center">
            <div class="text-[10px] text-black/70">
              Total {{ $totalItems }} produk :
              <span class="font-extrabold text-red-700">Rp. {{ number_format($totalPrice,0,',','.') }}</span>
            </div>

            <div class="flex-1"></div>

            {{-- @if($orderId)
              <a href="{{ route('orders.show', $orderId) }}"
                 class="h-9 px-4 rounded-md bg-white/80 border border-black/20 text-[11px] font-bold grid place-items-center">
                Detail
              </a>
            @endif --}}

            @php
                // status dari order yg sedang diloop
                $st = strtolower((string)($status ?? ''));
            @endphp

            @if(in_array($st, ['completed','selesai']))
              @php
                $orderReview = ($myReviews ?? collect())[$orderId] ?? null;
              @endphp

              @if(!$orderReview)
                <a href="{{ route('reviews.create', $orderId) }}"
                    class="h-9 px-4 rounded-md bg-white/80 border border-black/20 text-[11px] font-bold grid place-items-center hover:bg-slate-100">
                    Beri Penilaian
                </a>
              @elseif((int)($orderReview->edited_count ?? 0) === 0)
                <a href="{{ route('reviews.create', $orderId) }}"
                    class="h-9 px-4 rounded-md bg-amber-50 border border-amber-300 text-amber-800 text-[11px] font-bold grid place-items-center hover:bg-amber-100"
                    title="Anda dapat mengubah ulasan ini 1 kali">
                    Ubah Penilaian (1x)
                </a>
              @else
                <span class="h-9 px-4 rounded-md bg-slate-100 border border-black/10 text-slate-400 text-[11px] font-bold grid place-items-center cursor-not-allowed"
                    title="Batas ubah ulasan telah tercapai (maksimal 1 kali)">
                    Penilaian Selesai
                </span>
              @endif
            @endif

            <button type="button"
              class="ml-2 h-9 px-4 rounded-md bg-red-600 text-white text-[11px] font-extrabold">
              Beli Lagi
            </button>
          </div>
        </div>

      @empty
        <div class="rounded-md bg-white/35 border border-black/10 p-4 text-[11px] text-black/70">
          Belum ada pesanan pada tab ini.
        </div>
      @endforelse
    </div>
  </section>
</div>
@endsection
