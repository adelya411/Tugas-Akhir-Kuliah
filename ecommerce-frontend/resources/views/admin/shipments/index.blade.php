@extends('admin.layout')

@section('admin_content')
<div class="space-y-6">

  {{-- HEADER SECTION --}}
  <div class="rounded-xl bg-white/70 backdrop-blur-sm border border-black/10 p-5 shadow-sm">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
      <div>
        <h1 class="text-base font-black text-slate-800">
          Kelola Pengiriman & Ekspedisi (Shipments)
        </h1>
        <p class="text-[11px] text-slate-500 mt-0.5">
          Setelah pembayaran diverifikasi (Paid), admin wajib membuat shipment (memilih kurir & no resi) agar pesanan dapat dikirim ke pelanggan.
        </p>
      </div>

      {{-- Stat Cards Mini --}}
      <div class="flex items-center gap-2 flex-wrap text-[11px]">
        <div class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-extrabold flex items-center gap-1.5">
          <span>⏳ Menunggu Shipment:</span>
          <span class="px-1.5 py-0.2 rounded bg-amber-200 text-amber-900">{{ count($waitingOrders) }}</span>
        </div>
        <div class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-extrabold flex items-center gap-1.5">
          <span>📦 Total Shipment:</span>
          <span class="px-1.5 py-0.2 rounded bg-emerald-200 text-emerald-900">{{ count($shipments) }}</span>
        </div>
      </div>
    </div>
  </div>

  {{-- ALERT NOTIFIKASI --}}
  @if(session('status'))
    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-800 shadow-sm flex items-center gap-2">
      <span class="text-sm">✓</span>
      <span>{{ session('status') }}</span>
    </div>
  @endif

  @if(isset($errors) && $errors->any())
    <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-[11px] font-bold text-red-800 shadow-sm">
      {{ $errors->first() }}
    </div>
  @endif

  {{-- SECTION 1: PESANAN YANG MENUNGGU SHIPMENT OLEH ADMIN --}}
  <div class="rounded-xl bg-white/70 backdrop-blur-sm border border-amber-300 p-5 shadow-sm">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-amber-200">
      <div class="flex items-center gap-2">
        <span class="h-3 w-3 rounded-full bg-amber-500 animate-ping"></span>
        <h2 class="text-sm font-black text-amber-950">
          Pesanan Siap Dikirim (Menunggu Pembuatan Shipment)
        </h2>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300">
          {{ count($waitingOrders) }} Pesanan
        </span>
      </div>
      <div class="text-[10px] text-amber-800 font-semibold hidden md:block">
        Pembayaran telah lunas. Admin harus memproses pengiriman berikut.
      </div>
    </div>

    <div class="space-y-4">
      @forelse($waitingOrders as $wo)
        <div class="p-4 rounded-xl bg-white border border-amber-200/80 shadow-sm hover:shadow transition">
          <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            
            {{-- Info Order & Pelanggan --}}
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="font-black text-sm text-slate-800">
                  Order #{{ $wo->order_no }}
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200">
                  ✓ Pembayaran Lunas (Paid)
                </span>
                <span class="text-[10px] text-slate-400 font-bold">
                  ID: #{{ $wo->id }}
                </span>
              </div>

              <div class="text-[11px] text-slate-600 mt-2 space-y-1">
                <div>
                  👤 Pemesan: <strong class="text-slate-800">{{ $wo->customer_name ?? 'Pelanggan #'.$wo->id }}</strong>
                  @if(!empty($wo->no_telepon))
                    • 📞 <span>{{ $wo->no_telepon }}</span>
                  @endif
                </div>
                <div>
                  📍 Alamat Pengiriman: <strong class="text-slate-800">{{ $wo->alamat_kirim }}</strong>
                </div>
                <div>
                  📦 Produk:
                  @if(!empty($wo->items) && count($wo->items) > 0)
                    @foreach($wo->items as $item)
                      <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-700 mr-1 mb-1">
                        {{ $item->nama }} (x{{ $item->jumlah }})
                      </span>
                    @endforeach
                  @else
                    <span class="text-slate-400">1 Item Pesanan</span>
                  @endif
                </div>
              </div>

              <div class="mt-2 text-[12px] font-black text-red-600">
                Total Nilai: Rp {{ number_format($wo->total_harga, 0, ',', '.') }}
              </div>
            </div>

            {{-- Form Cepat Buat Shipment --}}
            <div class="lg:w-96 p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex-shrink-0">
              <div class="text-[11px] font-black text-slate-800 mb-2 flex items-center justify-between">
                <span>🚚 Buat Shipment Sekarang</span>
                <span class="text-[9px] text-slate-400 font-bold">Order ID: {{ $wo->id }}</span>
              </div>

              <form method="POST" action="{{ route('admin.shipments.store') }}" class="space-y-2">
                @csrf
                <input type="hidden" name="order_id" value="{{ $wo->id }}">

                <div>
                  <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Pilih Kurir:</label>
                  <select name="kurir" required
                          class="w-full h-8 rounded-lg bg-white border border-slate-200 px-2.5 text-[11px] font-bold text-slate-800 outline-none focus:border-emerald-500">
                    <option value="JNE">JNE Express</option>
                    <option value="J&T Express">J&T Express</option>
                    <option value="SiCepat">SiCepat Ekspres</option>
                    <option value="Pos Indonesia">Pos Indonesia</option>
                    <option value="Anteraja">Anteraja</option>
                    <option value="Kurir Lokal (Canduang)">Kurir Lokal (Canduang)</option>
                  </select>
                </div>

                <div>
                  <div class="flex items-center justify-between mb-0.5">
                    <label class="block text-[10px] font-bold text-slate-600">Nomor Resi:</label>
                    <button type="button"
                            onclick="document.getElementById('resi-{{ $wo->id }}').value = 'MAMI-RESI-' + '{{ $wo->id }}' + '-' + Math.floor(1000 + Math.random() * 9000);"
                            class="text-[9px] text-emerald-700 hover:text-emerald-900 font-bold underline cursor-pointer">
                      + Auto Resi
                    </button>
                  </div>
                  <input id="resi-{{ $wo->id }}" name="resi" type="text" required
                         value="MAMI-{{ strtoupper(substr($wo->order_no, -6)) }}"
                         placeholder="Contoh: JNE8829102"
                         class="w-full h-8 rounded-lg bg-white border border-slate-200 px-2.5 text-[11px] font-mono font-bold text-slate-800 outline-none focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                  <div>
                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Status Awal:</label>
                    <select name="initial_status"
                            class="w-full h-8 rounded-lg bg-white border border-slate-200 px-2 text-[10px] font-bold text-slate-800 outline-none">
                      <option value="dikirim" selected>Langsung Dikirim</option>
                      <option value="diproses">Sedang Diproses</option>
                    </select>
                  </div>

                  <div class="flex items-end">
                    <button type="submit"
                            class="w-full h-8 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black transition shadow-sm flex items-center justify-center gap-1 cursor-pointer">
                      <span>Kirim</span> ➔
                    </button>
                  </div>
                </div>
              </form>
            </div>

          </div>
        </div>
      @empty
        <div class="p-6 rounded-xl bg-white border border-dashed border-amber-200 text-center">
          <div class="text-2xl mb-1">🎉</div>
          <div class="text-xs font-bold text-slate-700">Semua pesanan lunas telah dibuatkan shipment</div>
          <div class="text-[10px] text-slate-400 mt-0.5">Pesanan baru yang diverifikasi pembayarannya akan muncul di sini.</div>
        </div>
      @endforelse
    </div>
  </div>

  {{-- SECTION 2: DAFTAR SHIPMENT BERJALAN & RIWAYAT PENGIRIMAN --}}
  <div class="rounded-xl bg-white/70 backdrop-blur-sm border border-black/10 p-5 shadow-sm">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
      <div>
        <h2 class="text-sm font-black text-slate-800">
          Daftar Pengiriman Berjalan (Riwayat Shipment)
        </h2>
        <p class="text-[11px] text-slate-500 mt-0.5">
          Pantau dan perbarui status pengiriman pesanan pelanggan dari "Dikirim" hingga "Sampai".
        </p>
      </div>

      {{-- Filter Status --}}
      <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-lg border border-black/5 text-[11px]">
        <a href="{{ route('admin.shipments') }}"
           class="px-2.5 py-1 rounded-md font-bold transition {{ empty($filterStatus) ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
          Semua
        </a>
        <a href="{{ route('admin.shipments', ['status' => 'diproses']) }}"
           class="px-2.5 py-1 rounded-md font-bold transition {{ ($filterStatus === 'diproses') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
          Diproses
        </a>
        <a href="{{ route('admin.shipments', ['status' => 'dikirim']) }}"
           class="px-2.5 py-1 rounded-md font-bold transition {{ ($filterStatus === 'dikirim') ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
          Dikirim
        </a>
        <a href="{{ route('admin.shipments', ['status' => 'sampai']) }}"
           class="px-2.5 py-1 rounded-md font-bold transition {{ ($filterStatus === 'sampai') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
          Sampai
        </a>
      </div>
    </div>

    <div class="space-y-3">
      @forelse($shipments as $s)
        @php
          $id         = $s->id;
          $orderId    = $s->order_id;
          $kurir      = $s->kurir;
          $resi       = $s->resi;
          $shipStatus = strtolower($s->shipment_status);
          $orderNo    = $s->order_no ?? '-';
          $customer   = $s->customer_name ?? 'Pelanggan';
          $alamat     = $s->alamat_kirim ?? '-';
          $total      = (int) ($s->total_harga ?? 0);
        @endphp

        <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-sm hover:shadow transition flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          
          {{-- Info Pengiriman --}}
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-black text-sm text-slate-800">
                Shipment #{{ $id }}
              </span>
              <span class="text-xs font-bold text-slate-500">
                — Order #{{ $orderNo }}
              </span>

              @if($shipStatus === 'sampai')
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                  ✓ Sampai (Selesai)
                </span>
              @elseif($shipStatus === 'dikirim')
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200">
                  🚚 Sedang Dikirim
                </span>
              @elseif($shipStatus === 'diproses')
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">
                  ⚙️ Diproses Petani
                </span>
              @else
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-800 border border-red-200">
                  ✕ {{ ucfirst($shipStatus) }}
                </span>
              @endif
            </div>

            <div class="text-[11px] text-slate-600 mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1">
              <span>Kurir: <strong class="text-slate-800">{{ $kurir }}</strong></span>
              <span>No Resi: <strong class="font-mono text-emerald-800">{{ $resi }}</strong></span>
              <span>Penerima: <strong class="text-slate-800">{{ $customer }}</strong></span>
              <span>Total: <strong class="text-red-600">Rp {{ number_format($total, 0, ',', '.') }}</strong></span>
            </div>

            <div class="text-[10px] text-slate-500 mt-1">
              📍 Alamat Tujuan: <span class="text-slate-700">{{ $alamat }}</span>
            </div>
          </div>

          {{-- Aksi Perbarui Status Shipment --}}
          <div class="flex items-center gap-2 flex-shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
            @if($shipStatus === 'dikirim')
              {{-- Tombol Cepat: Tandai Sampai --}}
              <form method="POST" action="{{ route('admin.shipments.status', ['id' => $id]) }}" class="inline">
                @csrf
                <input type="hidden" name="status" value="sampai">
                <button type="submit"
                        class="h-9 px-3.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black transition shadow-sm flex items-center gap-1 cursor-pointer">
                  ✓ Tandai Sampai
                </button>
              </form>
            @endif

            {{-- Form Dropdown Update Status --}}
            <form method="POST" action="{{ route('admin.shipments.status', ['id' => $id]) }}" class="flex items-center gap-1.5">
              @csrf
              <select name="status"
                      class="h-9 rounded-lg bg-slate-50 border border-slate-200 px-2.5 text-[11px] font-bold text-slate-800 outline-none focus:bg-white focus:border-emerald-500">
                <option value="diproses" {{ $shipStatus === 'diproses' ? 'selected' : '' }}>Diproses</option>
                <option value="dikirim"  {{ $shipStatus === 'dikirim' ? 'selected' : '' }}>Dikirim</option>
                <option value="sampai"   {{ $shipStatus === 'sampai' ? 'selected' : '' }}>Sampai</option>
                <option value="gagal"    {{ $shipStatus === 'gagal' ? 'selected' : '' }}>Gagal</option>
              </select>
              <button type="submit"
                      class="h-9 px-3 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-black transition shadow-sm cursor-pointer">
                Update
              </button>
            </form>
          </div>

        </div>
      @empty
        <div class="text-center py-10 bg-white rounded-xl border border-black/10">
          <div class="text-3xl mb-2">🚚</div>
          <div class="font-bold text-sm text-slate-700">Belum ada riwayat pengiriman</div>
          <div class="text-xs text-slate-400 mt-1">Buat shipment pada daftar pesanan siap dikirim di atas.</div>
        </div>
      @endforelse
    </div>
  </div>

</div>
@endsection
