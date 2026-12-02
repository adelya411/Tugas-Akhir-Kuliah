@extends('layouts.auth')
@section('title', 'MAMI - Detail Produk')

@section('content')
@php
//akun
      $user = session('backend_user');
    $role = $user['jenis_pengguna'] ?? null;

    if ($role === 'Petani') {
        $profileUrl = route('petani.profile');
    } elseif ($role === 'Pelanggan') {
        $profileUrl = route('pelanggan.profile');
    } else {
        $profileUrl = route('login'); // belum login
    }

    //keranjang
     $cartUrl = ($role === 'Pelanggan')
      ? route('cart')
      : '#';

  // Berat UI (karena di DB belum ada varian berat)
  $weights = ['1kg'];

  // helper gambar produk (backend proxy)
  $productImg = $product->foto_produk
      ? route('product.image', ['path' => $product->foto_produk])
      : asset('pictures/placeholder.png');

  // seller fallback
  $seller = $product->seller ?? null;
  $sellerName = $seller->name ?? 'Abang Sayur';
  $sellerAvatar = ($seller && !empty($seller->avatar))
      ? (preg_match('/^https?:\/\//i', $seller->avatar) ? $seller->avatar : asset('storage/'.ltrim($seller->avatar,'/')))
      : asset('pictures/placeholder-user.png');

  $avgRating = number_format((float)($product->avg_rating ?? 0), 1);
  $totalReview = (int)($product->total_review ?? 0);

  // reviews aman (kalau belum ada tabel review)
  $reviews = $reviews ?? collect();
@endphp

<div class="mx-auto max-w-md md:max-w-6xl">

  {{-- Top Bar --}}
  <div class="flex items-center gap-2">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-11 w-11 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-9 w-9 object-contain">
    </a>

    <div class="flex-1">
      <div class="relative">
        <input
          class="w-full h-11 rounded-md bg-white/25 border border-black/10 pl-3 pr-12 text-sm outline-none placeholder:text-black/60"
          value="{{ $product->nama }}"
          placeholder="Cari produk..."
        />
        <button type="button"
          class="absolute right-2 top-1/2 -translate-y-1/2 h-8 w-9 rounded-md bg-white/40 border border-black/10 grid place-items-center">
          🔍
        </button>
      </div>
    </div>

      <a href="{{ route('cart') }}"
        class="h-10 w-10 rounded-md bg-white/25 border border-black/10 grid place-items-center"
        aria-label="Keranjang">
        🛒
      </a>
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  {{-- Top section --}}
  <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">

    {{-- gambar --}}
    <div class="rounded-lg bg-mami-card/60 border border-black/10 p-3 relative">
      <button type="button" class="absolute right-3 top-3 h-8 w-8 rounded-md bg-white/50 border border-black/10 grid place-items-center" aria-label="Wishlist">
        ♡
      </button>

      <div class="rounded-lg bg-white/25 border border-black/10 p-3 grid place-items-center">
        <img src="{{ $productImg }}" alt="{{ $product->nama }}" class="w-56 h-56 object-contain">
      </div>
    </div>

    {{-- detail --}}
    <div class="rounded-lg bg-mami-card/60 border border-black/10 p-4">
      <div class="text-sm font-extrabold">{{ $product->nama }}</div>

      <div class="mt-1 flex items-center gap-2 text-[11px] text-black/80">
        <span class="text-orange-500 font-extrabold">★</span>
        <span class="font-bold">{{ $avgRating }}</span>
        <span class="text-black/60">|</span>
        <span class="text-black/70">{{ $totalReview }} Penilaian</span>
        <span class="text-black/60">|</span>
        <span class="text-black/70">{{ $product->terjual ?? 0 }} Terjual</span>
      </div>

      <div class="mt-2 text-[12px] font-extrabold text-red-700">
        Rp. {{ number_format((int)$product->harga,0,',','.') }}
      </div>

      {{-- Berat --}}
    <div class="mt-4 text-[11px] font-bold">Berat</div>
        <div class="mt-2 flex items-center gap-2" id="weightButtons">
        @foreach($weights as $i => $w)
            <button type="button"
            data-weight="{{ $w }}"
            class="h-8 px-3 rounded-md border border-black/20 text-[11px] font-bold {{ $i === 0 ? 'bg-white/70' : 'bg-white/30' }}">
            {{ $w }}
            </button>
        @endforeach
        </div>

        {{-- Kuantitas --}}
        <div class="mt-4 flex items-center gap-3">
        <div class="text-[11px] font-bold w-20">Kuantitas</div>
        <div class="flex items-center rounded-md overflow-hidden border border-black/20">
            <button type="button" id="qtyMinus" class="h-8 w-9 bg-white/40 font-extrabold">-</button>
            <div id="qtyDisplay" class="h-8 w-10 bg-white/70 grid place-items-center text-[11px] font-bold">1</div>
            <button type="button" id="qtyPlus" class="h-8 w-9 bg-white/40 font-extrabold">+</button>
        </div>
        <div class="text-[11px] text-black/60 font-semibold">
            Stok sisa: {{ (int)$product->stok }}
        </div>
        </div>

        {{-- FORM: Masuk Keranjang --}}
        {{-- <form method="POST" action="{{ route('cart.add') }}" class="mt-4 flex items-center gap-3" id="formCart">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->ID }}">
            <input type="hidden" name="weight" id="cartWeight" value="250 gr">
            <input type="hidden" name="qty" id="cartQty" value="1">

            <button type="submit"
                class="h-9 flex-1 rounded-md bg-white/70 border border-black/20 text-[11px] font-bold flex items-center justify-center gap-2">
                🛒 Masuk Keranjang
            </button>
        </form> --}}

        {{-- FORM: Beli Sekarang --}}
        <form method="POST" action="{{ route('buy.now') }}" class="mt-3 flex items-center gap-3" id="formBuyNow">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="weight" id="buyWeight" value="250 gr">
            <input type="hidden" name="qty" id="buyQty" value="1">

            <button type="submit"
                class="h-9 flex-1 rounded-md bg-red-600 text-white text-[11px] font-extrabold"
                {{ (int)$product->stok <= 0 ? 'disabled' : '' }}>
                Beli Sekarang
            </button>
        </form>

        {{-- Script kecil untuk weight & qty --}}
        <script>
        (function () {
            const maxStock = {{ (int)$product->stok }};
            let qty = maxStock > 0 ? 1 : 0;
            let selectedWeight = '250 gr';

            const qtyDisplay = document.getElementById('qtyDisplay');
            const buyQty = document.getElementById('buyQty');
            const buyWeight = document.getElementById('buyWeight');

            // check elements existence for safe handling if some commented out
            const cartQty = document.getElementById('cartQty');
            const cartWeight = document.getElementById('cartWeight');

            function sync() {
            qtyDisplay.textContent = qty;
            if (cartQty) cartQty.value = qty;
            buyQty.value = qty;
            if (cartWeight) cartWeight.value = selectedWeight;
            buyWeight.value = selectedWeight;
            }

            document.getElementById('qtyMinus').addEventListener('click', function () {
            qty = Math.max(maxStock > 0 ? 1 : 0, qty - 1);
            sync();
            });

            document.getElementById('qtyPlus').addEventListener('click', function () {
            qty = Math.min(maxStock, qty + 1);
            sync();
            });

            // weight buttons
            const wrap = document.getElementById('weightButtons');
            const buttons = wrap.querySelectorAll('button[data-weight]');

            buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                selectedWeight = btn.getAttribute('data-weight');

                // UI highlight
                buttons.forEach(b => b.classList.remove('bg-white/70'));
                buttons.forEach(b => b.classList.add('bg-white/30'));
                btn.classList.remove('bg-white/30');
                btn.classList.add('bg-white/70');

                sync();
            });
            });

            sync();
        })();
        </script>

      @if((int)$product->stok <= 0)
        <div class="mt-2 text-[11px] font-bold text-red-700">Stok habis</div>
      @endif
    </div>
  </div>

    {{-- Seller row --}}
    <div class="mt-4 rounded-lg bg-mami-card/50 border border-black/10 p-4">
        <div class="flex items-center gap-3">
            @php
            $seller = $product->seller; // user (petani) dari user_id produk

            // kalau belum punya tabel store, amanin link-nya dulu
            $storeUrl = ($seller && Route::has('store.show'))
                ? route('store.show', $seller->id)
                : '#';

            // kalau user belum punya kolom avatar, pakai placeholder
            $sellerAvatar = asset('pictures/placeholder-user.png');

            // Nama petani sesuai struktur tabel users kamu
            $sellerName = $seller?->nama_lengkap ?? 'Petani tidak ditemukan';
            @endphp

            <a href="{{ $storeUrl }}" class="flex items-center gap-3">
            <div class="h-12 w-12 rounded-full bg-white/60 border border-black/10 overflow-hidden grid place-items-center">
                <img src="{{ $sellerAvatar }}" class="h-10 w-10 object-cover" alt="seller">
            </div>

            <div>
                <div class="text-[12px] font-extrabold leading-tight hover:underline">
                {{ $sellerName }}
                </div>
                <div class="text-[10px] text-black/60">
                {{ $seller?->username ?? '' }}
                </div>
            </div>
            </a>

            <div class="flex-1"></div>

            <div class="flex items-center gap-2">
            <button type="button"
                class="h-8 px-3 rounded-md bg-red-600 text-white text-[11px] font-bold">

            </button>

            <a href="{{ $storeUrl }}"
                class="h-8 px-3 rounded-md bg-white/60 border border-black/20 text-[11px] font-bold grid place-items-center">

            </a>
            </div>
        </div>

        {{-- <div class="mt-3 grid grid-cols-2 gap-2 text-[11px]">
            <div class="flex items-center justify-between bg-white/30 border border-black/10 rounded-md px-3 py-2">
            <span class="font-bold">Penilaian</span>
            <span class="font-extrabold text-red-700">{{ $sellerTotalReviews ?? 0 }}</span>
            </div>
            <div class="flex items-center justify-between bg-white/30 border border-black/10 rounded-md px-3 py-2">
            <span class="font-bold">Produk</span>
            <span class="font-extrabold text-red-700">{{ $sellerTotalProducts ?? 0 }}</span>
            </div>
        </div> --}}
    </div>


  {{-- Deskripsi --}}
  <div class="mt-5 rounded-lg bg-mami-card/40 border border-black/10 p-4 text-[11px] leading-relaxed">
    <div class="font-extrabold">Deskripsi</div>

    <p class="mt-2 font-bold">
      {{ $product->nama }} - Segar, Harum, dan Berkualitas!!!
    </p>

    <div class="mt-3 font-extrabold">Deskripsi Produk :</div>
    <p class="mt-1 text-black/80 whitespace-pre-line">
      {{ $product->deskripsi ?? '-' }}
    </p>

    <div class="mt-4 font-extrabold">Spesifikasi</div>
    <ul class="mt-2 space-y-1 text-black/80">
      <li><span class="font-bold">Kategori</span> : {{ $product->kategori ?? '-' }}</li>
      <li><span class="font-bold">Stok</span> : {{ (int)$product->stok }}</li>
    </ul>
  </div>

  {{-- Penilaian Produk --}}
  {{-- ===== ULASAN ===== --}}
<div id="ulasan" class="mt-10 scroll-mt-24">
  <div class="flex items-center justify-between">
    <h3 class="text-lg font-extrabold">Ulasan</h3>
    <span class="text-sm text-black/60">
      {{ isset($reviews) ? $reviews->count() : 0 }} ulasan
    </span>
  </div>

  @if(session('review_submitted'))
    <div class="mt-3 rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
      ✅ Ulasan berhasil dikirim!
    </div>
  @endif

  @php
    $highlightId = session('review_id');
  @endphp

  <div class="mt-4 space-y-3">
    @forelse(($reviews ?? collect()) as $rv)
      <div class="rounded-xl border border-black/10 bg-white p-4
        {{ ($highlightId && (int)$highlightId === (int)$rv->id) ? 'ring-2 ring-emerald-300' : '' }}">
        <div class="flex items-start justify-between gap-3">
          <div>
            <div class="text-sm font-bold">{{ $rv->user?->nama_lengkap ?? $rv->user?->username ?? ('User #' . $rv->user_id) }}</div>
            <div class="text-xs text-black/50">{{ $rv->created_at?->format('d M Y H:i') }}</div>
          </div>
          <div class="text-sm font-extrabold">⭐ {{ $rv->rating }}/5</div>
        </div>

        @php
          $reviewContent = $rv->komentar ?: $rv->comment;
        @endphp
        @if($reviewContent)
          <div class="mt-2 text-sm text-black/80 whitespace-pre-line">
            {{ $reviewContent }}
          </div>
        @endif
      </div>
    @empty
      <div class="rounded-xl border border-black/10 bg-white p-5 text-sm text-black/60">
        Belum ada ulasan untuk produk ini.
      </div>
    @endforelse
  </div>
</div>

</div>
@endsection
