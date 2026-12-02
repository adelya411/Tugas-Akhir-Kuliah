@extends('layouts.auth')
@section('title', 'MAMI - Checkout')

@section('content')
<div class="mx-auto max-w-md md:max-w-4xl">

  {{-- Header mini --}}
  <div class="flex items-center justify-between">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-11 w-11 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-9 w-9 object-contain">
    </a>

    <div class="flex items-center gap-2">
      <a href="{{ route('cart') }}" class="h-11 w-11 rounded-md bg-white/25 border border-black/10 grid place-items-center" title="Keranjang">🛒</a>
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  {{-- Back --}}
  <a href="{{ route('cart') }}" class="mt-3 inline-flex items-center gap-2 text-[11px] font-bold">
    <span class="h-7 w-7 rounded-full bg-white/60 border border-black/10 grid place-items-center">‹</span>
    Kembali ke keranjang
  </a>

  @if($errors->any())
    <div class="mt-3 rounded-md bg-white/70 border border-red-200 p-2 text-[11px] text-red-700 font-bold">
      {{ $errors->first() }}
    </div>
  @endif

  <form method="POST" action="{{ route('checkout.place') }}">
    @csrf

    {{-- Address --}}
    <div class="mt-3 rounded-md bg-white/35 border border-black/10 px-3 py-3">
      <div class="flex items-start gap-3">
        <div class="text-red-600 text-lg leading-none">📍</div>

        <div class="flex-1">
          <div class="text-[11px] font-extrabold">Alamat Pengiriman</div>
          <div class="mt-1 text-[10px] text-black/70">{{ $address }}</div>
        </div>

        <div class="flex items-center gap-2">
          <span class="px-2 py-1 rounded-md border border-red-300 text-[9px] font-extrabold text-red-600 bg-red-50">
            Utama
          </span>
          <button type="button" class="text-[10px] font-bold">Ubah</button>
        </div>
      </div>
    </div>

    {{-- Products ordered --}}
    <div class="mt-3 rounded-md bg-white/35 border border-black/10 overflow-hidden">
      <div class="px-3 py-2 border-b border-black/10 text-[11px] font-extrabold">
        Produk Dipesan
      </div>

      {{-- table header --}}
      <div class="px-3 py-2 text-[10px] text-black/70 grid grid-cols-12 gap-2 border-b border-black/10">
        <div class="col-span-5 font-bold">Produk Dipesan</div>
        <div class="col-span-3 text-center font-bold">Harga Satuan</div>
        <div class="col-span-2 text-center font-bold">Jumlah</div>
        <div class="col-span-2 text-right font-bold">Subtotal Produk</div>
      </div>

      {{-- store row (simple: tampilkan nama seller dari item pertama) --}}
      @php
        $first = $lines[0]['product'] ?? null;
        $sellerName = $first?->seller?->nama_lengkap ?? $first?->seller?->username ?? 'Seller';
        $sellerId = $first?->user_id ?? 0;
      @endphp

      <div class="px-3 py-2 border-b border-black/10 flex items-center gap-3">
        <div class="text-[10px] font-extrabold">{{ $sellerName }}</div>
        <a href="{{ route('chat.seller', $sellerId) }}"
           class="h-6 px-3 rounded-md bg-white/70 border border-black/20 text-[9px] font-bold grid place-items-center">
          Chat seller
        </a>
      </div>

      {{-- items rows --}}
      <div class="divide-y divide-black/10">
        @foreach($lines as $it)
          @php
            $p = $it['product'];
            $img = $p->foto_produk
              ? route('product.image', ['path' => $p->foto_produk])
              : asset('pictures/placeholder.png');
          @endphp

          <div class="px-3 py-3 grid grid-cols-12 gap-2 items-center">
            <div class="col-span-5 flex items-center gap-3">
              <div class="h-10 w-14 rounded-md bg-white/40 border border-black/10 overflow-hidden grid place-items-center">
                <img src="{{ $img }}" alt="{{ $p->nama }}" class="w-full h-full object-contain">
              </div>
              <div class="text-[10px] font-bold leading-snug">
                {{ $p->nama }}
                <div class="text-[9px] text-black/60">{{ $it['weight'] }}</div>
              </div>
            </div>

            <div class="col-span-3 text-center text-[10px] font-bold">
              Rp. {{ number_format($it['price'],0,',','.') }}
            </div>

            <div class="col-span-2 text-center text-[10px] font-bold">
              {{ $it['qty'] }}
            </div>

            <div class="col-span-2 text-right text-[10px] font-extrabold text-red-700">
              Rp. {{ number_format($it['total'],0,',','.') }}
            </div>
          </div>
        @endforeach
      </div>

      {{-- message to seller --}}
      <div class="px-3 py-3 border-t border-black/10 grid grid-cols-12 gap-2 items-center">
        <div class="col-span-4 text-[10px] font-bold">Pesan untuk Penjual :</div>
        <div class="col-span-8">
          <input name="note" class="w-full h-9 rounded-md bg-white/70 border border-black/10 px-3 text-[10px] outline-none"
                 placeholder="(Opsional) Tinggalkan pesan">
        </div>
      </div>

      {{-- Opsi Pengiriman Dinamis RajaOngkir --}}
      <div class="px-3 py-3 border-t border-black/10">
        <div class="flex items-center justify-between mb-2">
          <div class="text-[10px] font-bold">Opsi Pengiriman (RajaOngkir Ekspedisi) :</div>
          <span class="text-[9px] font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">✓ Tarif Dinamis</span>
        </div>

        <div class="grid gap-2">
          @forelse($shippingOptions as $idx => $opt)
            @php
              $fullName = $opt['courier'].' '.$opt['service'];
              $costVal = (int)$opt['cost'];
              $isChecked = ($idx === 0);
            @endphp
            <label class="flex items-center justify-between p-2 rounded-md bg-white/70 border border-black/10 cursor-pointer hover:bg-white transition text-[10px]">
              <div class="flex items-center gap-2">
                <input type="radio" name="shipping_service" value="{{ $fullName }}"
                       data-cost="{{ $costVal }}"
                       {{ $isChecked ? 'checked' : '' }}
                       onchange="updateShippingCost({{ $costVal }})"
                       class="h-3.5 w-3.5 text-emerald-600">
                <div>
                  <span class="font-extrabold text-slate-800">{{ $fullName }}</span>
                  <span class="text-[9px] text-black/60 block">{{ $opt['description'] ?? '' }} (Estimasi: {{ $opt['etd'] }})</span>
                </div>
              </div>
              <div class="font-extrabold text-slate-900">
                Rp. {{ number_format($costVal, 0, ',', '.') }}
              </div>
            </label>
          @empty
            <div class="text-[10px] text-black/60">Opsi kurir standar JNE Express</div>
            <input type="hidden" name="shipping_service" value="JNE REG">
          @endforelse
        </div>
      </div>

      {{-- total line --}}
      <div class="px-3 py-3 border-t border-black/10 flex items-center justify-end gap-2 text-[10px]">
        <div class="text-black/70">Total Pesanan :</div>
        <div id="displayGrandTotal" class="font-extrabold text-red-700 text-[12px]">
          Rp. {{ number_format($grandTotal,0,',','.') }}
        </div>
      </div>
    </div>

    {{-- Payment metode + summary --}}
    <div class="mt-3 rounded-md bg-white/35 border border-black/10 p-3" x-data="{ metode: 'bank' }">
      <div class="flex items-center gap-2">
        <div class="text-[10px] font-bold">Metode Pembayaran :</div>

        <button type="button"
          @click="metode='bank'"
          :class="metode ==='bank' ? 'bg-red-600 text-white border-red-600' : 'bg-white/70 border-black/20 text-black'"
          class="h-7 px-3 rounded-md border text-[10px] font-bold">
          Transfer Bank
        </button>

        <button type="button"
          @click="metode ='ewallet'"
          :class="metode ==='ewallet' ? 'bg-red-600 text-white border-red-600' : 'bg-white/70 border-black/20 text-black'"
          class="h-7 px-3 rounded-md border text-[10px] font-bold">
          E-Wallet
        </button>
      </div>

      {{-- hidden payment_metode sesuai validasi controller --}}
      <input type="hidden" name="payment_method" :value="metode==='bank' ? 'bank' : 'ewallet'">
      <input type="hidden" name="total_bayar" id="inputTotalBayar" value="{{ (int) $grandTotal }}">

      <div class="mt-3">
        {{-- Panel Transfer Bank --}}
        <div x-show="metode==='bank'" x-transition class="rounded-md bg-white/70 border border-black/20 p-3 text-[10px]">
          <div class="font-extrabold mb-2">Transfer Bank</div>
          <div class="grid gap-2">
            <label class="flex items-center gap-2">
              <input type="radio" name="bank" value="BNI" class="h-3.5 w-3.5" checked>
              <span class="font-bold">Bank BNI</span>
            </label>
            <label class="flex items-center gap-2">
              <input type="radio" name="bank" value="BRI" class="h-3.5 w-3.5">
              <span class="font-bold">Bank BRI</span>
            </label>
            <label class="flex items-center gap-2">
              <input type="radio" name="bank" value="Mandiri" class="h-3.5 w-3.5">
              <span class="font-bold">Bank Mandiri</span>
            </label>
            <label class="flex items-center gap-2">
              <input type="radio" name="bank" value="BCA" class="h-3.5 w-3.5">
              <span class="font-bold">Bank BCA</span>
            </label>
            <label class="flex items-start gap-2">
              <input type="radio" name="bank" value="Lain" class="h-3.5 w-3.5 mt-0.5">
              <div>
                <div class="font-bold">Bank Lain</div>
                <div class="text-[9px] text-black/60">Menerima transfer dari semua bank</div>
              </div>
            </label>
          </div>
        </div>

        {{-- Panel E-Wallet (bank boleh null) --}}
        <div x-show="metode==='ewallet'" x-transition class="rounded-md bg-white/70 border border-black/20 p-3 text-[10px]">
          <div class="font-extrabold mb-2">E-Wallet</div>
          <div class="grid gap-2 text-black/70">
            <div>Gopay / Dana / ShopeePay / QRIS</div>
            <div class="text-[9px]">Dapat dibayar otomatis melalui Midtrans Gateway di halaman pembayaran.</div>
          </div>
        </div>
      </div>

      {{-- Summary --}}
      <div class="mt-4 grid grid-cols-2 gap-2 text-[10px]">
        <div class="text-right text-black/70">Subtotal Pesanan :</div>
        <div class="text-right font-bold">Rp. {{ number_format($subtotal,0,',','.') }}</div>

        <div class="text-right text-black/70">Subtotal Pengiriman :</div>
        <div id="displayShippingCost" class="text-right font-bold">Rp. {{ number_format($shipping,0,',','.') }}</div>

        <div class="text-right text-black/70">Total Pembayaran :</div>
        <div id="displayGrandTotalSummary" class="text-right font-extrabold text-red-700 text-[12px]">Rp. {{ number_format($grandTotal,0,',','.') }}</div>
      </div>

      <div class="mt-4 flex justify-end">
        <button type="submit" class="h-9 px-8 rounded-md bg-red-600 hover:bg-red-700 text-white text-[11px] font-extrabold transition shadow-sm">
          Buat Pesanan
        </button>
      </div>
    </div>

  </form>
</div>

<script>
  const baseSubtotal = {{ (int) $subtotal }};
  function updateShippingCost(cost) {
    const grand = baseSubtotal + cost;
    const formattedGrand = 'Rp. ' + grand.toLocaleString('id-ID');
    const formattedShipping = 'Rp. ' + cost.toLocaleString('id-ID');

    const dispGrand = document.getElementById('displayGrandTotal');
    if (dispGrand) dispGrand.innerText = formattedGrand;

    const dispSummaryGrand = document.getElementById('displayGrandTotalSummary');
    if (dispSummaryGrand) dispSummaryGrand.innerText = formattedGrand;

    const dispShipping = document.getElementById('displayShippingCost');
    if (dispShipping) dispShipping.innerText = formattedShipping;

    const inputTotal = document.getElementById('inputTotalBayar');
    if (inputTotal) inputTotal.value = grand;
  }
</script>
@endsection
