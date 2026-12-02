@extends('petani._layout')

@php $active = 'pesanan'; @endphp

@section('title', 'MAMI - Pesanan')
@section('page_label', 'Pesanan')

@section('profile_content')
@php
  $orders = $orders ?? [];
  $q      = request('q', '');
  $tab    = request('tab', 'baru');

  $tabs = [
    'semua'     => ['label' => 'Semua',      'icon' => '🌿'],
    'baru'      => ['label' => 'Baru',       'icon' => '🧾'],
    'dikemas'   => ['label' => 'Dikemas',    'icon' => '📦'],
    'dikirim'   => ['label' => 'Dikirim',    'icon' => '🚚'],
    'selesai'   => ['label' => 'Selesai',    'icon' => '✅'],
    'dibatalkan'=> ['label' => 'Dibatalkan', 'icon' => '✖️'],
  ];

  // badge per tab (berdasarkan status backend)
  $mapStatus = [
    'baru'       => ['paid'],                 // sudah dibayar -> siap diproses petani
    'dikemas'    => ['processing', 'packed'], // processing/packed
    'dikirim'    => ['shipped'],
    'selesai'    => ['completed'],
    'dibatalkan' => ['cancelled'],
  ];

  $countBy = ['semua' => count($orders)];
  foreach ($orders as $o) {
    $st = strtolower($o['status'] ?? '');
    foreach ($mapStatus as $k => $allowed) {
      if (in_array($st, $allowed, true)) {
        $countBy[$k] = ($countBy[$k] ?? 0) + 1;
      }
    }
  }

  // filter tab
  $filtered = $orders;
  if ($tab !== 'semua') {
    $allowed = $mapStatus[$tab] ?? [];
    $filtered = array_values(array_filter($orders, function($o) use ($allowed) {
      $st = strtolower($o['status'] ?? '');
      return in_array($st, $allowed, true);
    }));
  }

  // optional search by order_no / buyer name
  if ($q !== '') {
    $qq = mb_strtolower($q);
    $filtered = array_values(array_filter($filtered, function($o) use ($qq) {
      $orderNo = mb_strtolower($o['order_no'] ?? '');
      $buyerNm = mb_strtolower($o['buyer']['nama_lengkap'] ?? '');
      return str_contains($orderNo, $qq) || str_contains($buyerNm, $qq);
    }));
  }

  // helper img
  $imgUrl = function ($path) {
    if (!$path) return asset('pictures/default.png');
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
    // jika backend mengirim relative path seperti "uploads/xxx.jpg"
    // sesuaikan BASE URL backend kamu:
    $base = rtrim(env('BACKEND_BASE_URL', 'http://localhost:8084'), '/');
    return $base . '/' . ltrim($path, '/');
  };

@endphp

<div class="-mx-4 px-4 py-6 bg-[#EEF2EE]">
  <div class="max-w-6xl mx-auto">

    <div class="text-[12px] text-black/60 mb-4">
      🏠 <span class="mx-1">Dashboard</span> / <span class="font-extrabold text-black">Pesanan</span>
    </div>

    <div class="bg-white rounded-2xl border border-black/10 p-5">
      <div class="flex items-center gap-3">
        <div class="text-2xl">🧾</div>
        <div>
          <div class="text-xl font-extrabold">Pesanan Masuk</div>
          <div class="text-[13px] text-black/60">Daftar pesanan. Tinjau, siapkan, dan atur pengiriman.</div>
        </div>

        <div class="ml-auto">
          <span class="px-3 py-1 rounded-full bg-[#4F6F3D]/10 text-[#4F6F3D] border border-[#4F6F3D]/20 text-[12px] font-extrabold">
            {{ ($countBy['baru'] ?? 0) }} pesanan baru
          </span>
        </div>
      </div>

      {{-- Tabs --}}
      <div class="mt-5 bg-[#F5F7F5] border border-black/10 rounded-xl p-2 flex flex-wrap gap-2">
        @foreach($tabs as $key => $meta)
          @php
            $isActive = $tab === $key;
            $badge = $key === 'semua' ? ($countBy['semua'] ?? 0) : ($countBy[$key] ?? 0);
          @endphp

          <a href="{{ request()->fullUrlWithQuery(['tab' => $key]) }}"
             class="px-4 h-10 rounded-xl border border-black/10 flex items-center gap-2 text-[12px]
                    {{ $isActive ? 'bg-white font-extrabold' : 'bg-white/60 hover:bg-white' }}">
            <span>{{ $meta['icon'] }}</span>
            <span>{{ $meta['label'] }}</span>
            <span class="ml-1 px-2 h-6 rounded-full bg-black/5 border border-black/10 grid place-items-center text-[11px] font-extrabold">
              {{ $badge }}
            </span>
          </a>
        @endforeach
      </div>

      {{-- Orders list --}}
      <div class="mt-5 space-y-4">
        @forelse($filtered as $o)
          @php
            $code    = $o['order_no'] ?? ('ORD-' . ($o['id'] ?? ''));
            $status  = strtolower($o['status'] ?? 'pending');
            $created = $o['created_at'] ?? null;

            $buyer   = $o['buyer'] ?? [];
            $buyerNm = $buyer['nama_lengkap'] ?? 'Pembeli';
            $phone   = $buyer['no_telepon'] ?? '-';
            $address = $buyer['alamat'] ?? ($o['alamat_kirim'] ?? '-');

            $items   = $o['items'] ?? [];
            $qtyTotal = array_sum(array_map(fn($it)=> (int)($it['qty'] ?? 0), $items));

            $subtotal = (int)($o['subtotal_harga'] ?? 0);
            $total    = (int)($o['total_harga'] ?? 0);

            // fallback subtotal kalau 0
            if ($subtotal === 0 && !empty($items)) {
              $subtotal = array_sum(array_map(fn($it)=> (int)($it['price'] ?? 0) * (int)($it['qty'] ?? 0), $items));
            }

            $canProcess = $status === 'processing'; // tombol proses aktif hanya saat paid
          @endphp

          <div class="bg-white rounded-2xl border border-black/10 p-4">
            <div class="flex items-start gap-4">
              <div class="h-12 w-12 rounded-xl bg-[#EEF2EE] border border-black/10 grid place-items-center text-xl">
                📋
              </div>

              <div class="flex-1">
                <div class="flex items-center gap-3">
                  <div class="font-extrabold text-[16px]">Kode: {{ $code }}</div>
                  @if($created)
                    <div class="text-[12px] text-black/50">{{ $created }}</div>
                  @endif

                  <div class="ml-auto text-[12px] font-extrabold text-black/60">
                    {{ strtoupper($status) }}
                  </div>
                </div>

                <div class="mt-2 text-[13px] text-black/70 space-y-1">
                  <div class="flex items-center gap-2"><span>👤</span><span class="font-bold text-black/80">{{ $buyerNm }}</span></div>
                  <div class="flex items-center gap-2"><span>📞</span><span>{{ $phone }}</span></div>
                  <div class="flex items-center gap-2"><span>📍</span><span>{{ $address }}</span></div>
                </div>

                <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
                  {{-- Items --}}
                  <div class="space-y-3">
                    @foreach($items as $it)
                      @php
                        $p = $it['product'] ?? [];
                        $pname = $p['nama'] ?? 'Produk';
                        $qty   = (int)($it['qty'] ?? 0);
                        $price = (int)($it['price'] ?? 0);
                        $img   = $p['foto_produk'] ?? null;
                      @endphp

                      <div class="flex items-center gap-3">
                        <div class="h-12 w-12 rounded-xl bg-[#EEF2EE] border border-black/10 overflow-hidden grid place-items-center">
                          <img src="{{ $imgUrl($img) }}"
                               class="h-full w-full object-cover"
                               alt="produk"
                               loading="lazy"
                               onerror="this.onerror=null;this.style.display='none';this.parentElement.innerHTML='🥬';">
                        </div>

                        <div class="flex-1 leading-tight">
                          <div class="font-extrabold">
                            {{ $pname }}
                            <span class="font-normal text-black/60">(x{{ $qty }})</span>
                          </div>
                          <div class="text-[12px] text-black/60">Rp {{ number_format($price,0,',','.') }}</div>
                        </div>
                      </div>
                    @endforeach
                  </div>

                  {{-- Summary --}}
                  <div class="rounded-xl bg-[#F7F9F7] border border-black/10 p-4">
                    <div class="text-right">
                      <div class="text-[28px] font-extrabold">
                        Rp {{ number_format($total ?: $subtotal,0,',','.') }}
                      </div>
                      <div class="text-[13px] text-black/60">Jumlah: <span class="font-extrabold text-black/70">{{ $qtyTotal }}</span> Produk</div>
                      <div class="mt-2 text-[13px] text-black/60">
                        Subtotal: <span class="font-extrabold text-black/80">Rp {{ number_format($subtotal,0,',','.') }}</span>
                      </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2">
                      <a href="{{ route('petani.orders.show', $o['id']) }}"
                         class="h-10 px-4 rounded-xl bg-white border border-black/10 text-[12px] font-extrabold grid place-items-center hover:bg-white/80">
                        Lihat Detail
                      </a>

                      <form method="POST" action="{{ route('petani.orders.process', $o['id']) }}">
                        @csrf
                        <button type="submit"
                          class="h-10 px-4 rounded-xl text-[12px] font-extrabold grid place-items-center text-white
                                 {{ $canProcess ? 'bg-[#4F6F3D] hover:opacity-90' : 'bg-gray-400 cursor-not-allowed' }}"
                          {{ $canProcess ? '' : 'disabled' }}>
                          Proses Pesanan
                        </button>
                      </form>
                    </div>
                  </div>
                </div>

                <div class="mt-3 text-[12px] text-black/50">
                  Jumlah: {{ $qtyTotal }} Produk
                </div>
              </div>
            </div>
          </div>

        @empty
          <div class="bg-white rounded-2xl border border-black/10 p-10 text-center">
            <div class="text-4xl mb-3">🧾</div>
            <div class="text-xl font-extrabold">Pesanan</div>
            <div class="text-[13px] text-black/60 mt-1">Tidak ada pesanan pada tab ini.</div>
          </div>
        @endforelse
      </div>

      <div class="mt-6 flex items-center justify-between text-[12px] text-black/60">
        <span></span>
        <span class="font-extrabold">1</span>
        <span></span>
      </div>

    </div>
  </div>
</div>
@endsection
