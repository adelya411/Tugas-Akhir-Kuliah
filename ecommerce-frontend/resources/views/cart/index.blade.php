@extends('layouts.auth')
@section('title','Keranjang')

@section('content')
@php
    $isLoggedIn = session()->has('backend_token');
    $user = session('backend_user');
    $role = is_array($user) ? ($user['jenis_pengguna'] ?? null) : null;

    // default link akun
    $accountRoute = 'login.show';

    if ($isLoggedIn) {
        if ($role === 'Petani') {
            $accountRoute = 'petani.profile';
        } else {
            // default: Pelanggan
            $accountRoute = 'profile.account'; // ganti kalau route pelanggan kamu beda
        }
    }

  $cart = $cart ?? [];
  $products = $products ?? collect();
  $sellers = $sellers ?? collect();

  $imgOf = function($p) {
    if (!$p) return asset('pictures/placeholder.png');
    return $p->foto_produk
      ? route('product.image', ['path' => $p->foto_produk])
      : asset('pictures/placeholder.png');
  };

  // siapkan grouping: seller_id => items[]
  $groups = [];
  foreach($cart as $key => $item){
    $p = $products[$item['product_id']] ?? null;
    $sellerId = $p?->user_id ?? 0;
    $groups[$sellerId][] = ['key'=>$key,'item'=>$item,'product'=>$p];
  }
@endphp

<div class="mx-auto max-w-md md:max-w-4xl p-4">
  {{-- Header bar (logo + icons) --}}
  <div class="flex items-center justify-between">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-12 w-12 rounded-full bg-white/60 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" class="h-10 w-10 object-contain" alt="MAMI">
    </a>

    <div class="flex items-center gap-2">
        <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" title="Keranjang">
            🛒
        </a>
        @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  <div class="mt-4 text-lg font-extrabold">Keranjang Belanja</div>

  @if($errors->any())
    <div class="mt-3 rounded-md bg-white/70 border border-red-200 p-2 text-[11px] text-red-700 font-bold">
      {{ $errors->first() }}
    </div>
  @endif

  @if(empty($cart))
    <div class="mt-4 rounded-lg bg-white/40 border border-black/10 p-4 text-sm text-black/70">
      Keranjang masih kosong.
    </div>
  @else

  <form method="POST" action="{{ route('cart.checkout') }}" id="checkoutForm">
    @csrf

    {{-- Pilih semua --}}
    <div class="mt-3 rounded-lg bg-white/40 border border-black/10 p-3 flex items-center gap-3">
      <input type="checkbox" id="checkAll" class="h-5 w-5">
      <div class="font-extrabold">Pilih Semua</div>
    </div>

    {{-- Group per seller --}}
    <div class="mt-3 space-y-3">
      @foreach($groups as $sellerId => $rows)
        @php
          $seller = $sellers[$sellerId] ?? null;
          $sellerName = $seller?->nama_lengkap ?? 'Penjual';
        @endphp

        <div class="rounded-lg bg-white/40 border border-black/10 overflow-hidden">

          {{-- seller header --}}
          <div class="p-3 flex items-center gap-3 border-b border-black/10">
            <input type="checkbox" class="h-5 w-5 sellerCheck" data-seller="{{ $sellerId }}">
            <div class="font-extrabold">{{ $sellerName }}</div>
            <div class="flex-1"></div>
            <a href="{{ route('chat.seller', $sellerId) }}" class="h-9 px-4 rounded-md bg-white/70 border border-black/10 font-bold text-[11px] grid place-items-center">
              Chat seller
            </a>
          </div>

          {{-- items --}}
          <div class="divide-y divide-black/10">
            @foreach($rows as $row)
              @php
                $key = $row['key'];
                $item = $row['item'];
                $p = $row['product'];
                $price = (int)($p?->harga ?? 0);
                $qty = (int)($item['qty'] ?? 1);
                $subtotal = $price * $qty;
              @endphp

              <div class="p-3 flex items-center gap-3 cart-row" data-key="{{ $key }}" data-seller="{{ $sellerId }}" data-price="{{ $price }}">
                <input type="checkbox" class="h-5 w-5 itemCheck" name="keys[]" value="{{ $key }}">

                <div class="h-16 w-16 rounded-md bg-white/60 border border-black/10 overflow-hidden grid place-items-center">
                  <img src="{{ $imgOf($p) }}" class="h-14 w-14 object-contain" alt="img">
                </div>

                <div class="flex-1">
                  <div class="text-[12px] font-extrabold leading-tight">
                    {{ $p?->nama ?? 'Produk' }}
                  </div>
                  <div class="text-[11px] text-black/70 mt-1">
                    Rp. {{ number_format($price,0,',','.') }}
                    <span class="ml-2 text-black/50">• {{ $item['weight'] ?? '-' }}</span>
                  </div>

                  {{-- qty controls --}}
                  <div class="mt-2 inline-flex items-center rounded-md overflow-hidden border border-black/15">
                    <button type="button" class="h-8 w-10 bg-white/60 font-extrabold qtyMinus">-</button>
                    <div class="h-8 w-10 bg-white/80 grid place-items-center text-[11px] font-extrabold qtyVal">{{ $qty }}</div>
                    <button type="button" class="h-8 w-10 bg-white/60 font-extrabold qtyPlus">+</button>
                  </div>
                </div>

                <div class="text-right">
                  <div class="text-[12px] font-extrabold text-red-700 subtotal">
                    Rp. {{ number_format($subtotal,0,',','.') }}
                  </div>

                  {{-- remove --}}
                  <form method="POST" action="{{ route('cart.remove') }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="key" value="{{ $key }}">
                    <button type="submit" class="h-9 w-11 rounded-md bg-white/60 border border-black/10 grid place-items-center" aria-label="Hapus">
                      🗑️
                    </button>
                  </form>
                </div>

                {{-- hidden form for qty update --}}
                <form method="POST" action="{{ route('cart.update') }}" class="hidden qtyForm">
                  @csrf
                  <input type="hidden" name="key" value="{{ $key }}">
                  <input type="hidden" name="qty" value="{{ $qty }}">
                </form>

              </div>
            @endforeach
          </div>

          {{-- footer total seller (optional) --}}
        </div>
      @endforeach
    </div>

    {{-- bottom total + buy --}}
    <div class="mt-4 rounded-lg bg-white/40 border border-black/10 p-4 flex items-center gap-3">
      <div class="text-[12px] font-extrabold">
        Total (<span id="selectedCount">0</span> Produk) :
        <span class="text-red-700" id="totalPrice">Rp. 0</span>
      </div>
      <div class="flex-1"></div>
      <button type="submit" class="h-11 px-8 rounded-md bg-red-600 text-white font-extrabold">
        Beli Sekarang
      </button>
    </div>
  </form>

  <script>
    (function () {
      const rupiah = (n) => 'Rp. ' + (n||0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

      const checkAll = document.getElementById('checkAll');
      const sellerChecks = document.querySelectorAll('.sellerCheck');
      const itemChecks = document.querySelectorAll('.itemCheck');

      const totalPriceEl = document.getElementById('totalPrice');
      const selectedCountEl = document.getElementById('selectedCount');

      function recalc() {
        let total = 0;
        let count = 0;

        document.querySelectorAll('.cart-row').forEach(row => {
          const key = row.dataset.key;
          const cb = row.querySelector('.itemCheck');
          if (cb.checked) {
            const price = parseInt(row.dataset.price || '0', 10);
            const qty = parseInt(row.querySelector('.qtyVal').textContent || '1', 10);
            total += price * qty;
            count += 1;
          }
        });

        totalPriceEl.textContent = rupiah(total);
        selectedCountEl.textContent = count.toString();
      }

      // check all
      checkAll.addEventListener('change', () => {
        itemChecks.forEach(cb => cb.checked = checkAll.checked);
        sellerChecks.forEach(cb => cb.checked = checkAll.checked);
        recalc();
      });

      // seller check controls its items
      sellerChecks.forEach(sc => {
        sc.addEventListener('change', () => {
          const sellerId = sc.dataset.seller;
          document.querySelectorAll(`.cart-row[data-seller="${sellerId}"] .itemCheck`).forEach(cb => {
            cb.checked = sc.checked;
          });
          // update checkAll state
          const allChecked = Array.from(itemChecks).every(cb => cb.checked);
          checkAll.checked = allChecked;
          recalc();
        });
      });

      // item change: sync seller checkbox + checkAll
      itemChecks.forEach(ic => {
        ic.addEventListener('change', () => {
          const row = ic.closest('.cart-row');
          const sellerId = row.dataset.seller;

          const sellerItems = Array.from(document.querySelectorAll(`.cart-row[data-seller="${sellerId}"] .itemCheck`));
          const sellerAll = sellerItems.every(cb => cb.checked);
          const sellerCheck = document.querySelector(`.sellerCheck[data-seller="${sellerId}"]`);
          if (sellerCheck) sellerCheck.checked = sellerAll;

          const allChecked = Array.from(itemChecks).every(cb => cb.checked);
          checkAll.checked = allChecked;
          recalc();
        });
      });

      // qty update + subtotal update + post to server
      document.querySelectorAll('.cart-row').forEach(row => {
        const minus = row.querySelector('.qtyMinus');
        const plus = row.querySelector('.qtyPlus');
        const qtyVal = row.querySelector('.qtyVal');
        const subtotalEl = row.querySelector('.subtotal');
        const price = parseInt(row.dataset.price || '0', 10);
        const form = row.querySelector('.qtyForm');
        const qtyInput = form.querySelector('input[name="qty"]');

        function syncSubtotal() {
          const qty = parseInt(qtyVal.textContent || '1', 10);
          subtotalEl.textContent = rupiah(price * qty);
          qtyInput.value = qty;
        }

        function submitQty() {
          // submit form update
          form.submit();
        }

        minus.addEventListener('click', () => {
          let q = parseInt(qtyVal.textContent || '1', 10);
          q = Math.max(1, q - 1);
          qtyVal.textContent = q.toString();
          syncSubtotal();
          recalc();
          submitQty();
        });

        plus.addEventListener('click', () => {
          let q = parseInt(qtyVal.textContent || '1', 10);
          q = Math.min(99, q + 1);
          qtyVal.textContent = q.toString();
          syncSubtotal();
          recalc();
          submitQty();
        });

        syncSubtotal();
      });

      // init total
      recalc();
    })();
  </script>

</div>
@endif
@endsection
