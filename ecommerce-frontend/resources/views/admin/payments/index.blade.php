@extends('admin.layout')

@section('admin_content')
<div class="rounded-xl bg-white/70 backdrop-blur-sm border border-black/10 p-5 shadow-sm">
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
    <div>
      <h1 class="text-base font-black text-slate-800">Verifikasi Pembayaran (Payments)</h1>
      <p class="text-[11px] text-slate-500 mt-0.5">
        Periksa bukti transfer pelanggan. Setelah pembayaran disetujui (Paid), lanjutkan proses ke menu Shipment untuk mengirim pesanan.
      </p>
    </div>
  </div>

  @if(session('status'))
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-800">
      {{ session('status') }}
    </div>
  @endif

  <div class="space-y-3">
    @forelse($payments as $p)
      @php
        $id       = $p['ID'] ?? ($p['id'] ?? null);
        $orderNo  = $p['order_no'] ?? '-';
        $status   = strtolower($p['payment_status'] ?? ($p['status'] ?? '-'));
        $method   = $p['payment_method'] ?? ($p['metode'] ?? '-');
        $bank     = $p['bank'] ?? '-';
        $total    = (int) ($p['total_harga'] ?? ($p['total_bayar'] ?? 0));
        $proof    = $p['payment_proof_url'] ?? ($p['bukti_bayar'] ?? null);
        $shipment = $p['shipment'] ?? null;

        $approveFormId = "approve-form-{$id}";
      @endphp

      <div class="p-4 rounded-xl bg-white border border-slate-200 shadow-sm hover:shadow transition">
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3">
          <div class="flex-1">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-black text-sm text-slate-800">
                Order #{{ $orderNo }}
              </span>
              <span class="text-[10px] text-slate-400 font-bold">
                (Order ID: {{ $id }})
              </span>

              @if($status === 'paid')
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                  ✓ Paid (Lunas)
                </span>
              @elseif($status === 'submitted')
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200">
                  ⏳ Menunggu Verifikasi
                </span>
              @elseif($status === 'failed' || $status === 'rejected')
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-red-100 text-red-800 border border-red-200">
                  ✕ Ditolak
                </span>
              @else
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700">
                  {{ ucfirst($status) }}
                </span>
              @endif
            </div>

            <div class="text-[11px] text-slate-500 mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5">
              <span>Metode: <strong class="text-slate-700 uppercase">{{ $method }}</strong></span>
              @if($bank && $bank !== '-')
                <span>Bank: <strong class="text-slate-700 uppercase">{{ $bank }}</strong></span>
              @endif
            </div>

            @if($proof)
              <div class="mt-2 text-[11px]">
                <a class="font-bold text-blue-700 hover:text-blue-900 underline inline-flex items-center gap-1"
                   href="{{ asset($proof) }}" target="_blank">
                  📄 Lihat Bukti Pembayaran
                </a>
              </div>
            @endif
          </div>

          <div class="text-left md:text-right flex-shrink-0">
            <div class="text-[10px] uppercase font-bold text-slate-400">Total Tagihan</div>
            <div class="text-base font-black text-red-600">
              Rp {{ number_format($total, 0, ',', '.') }}
            </div>
          </div>
        </div>

        {{-- STATUS PENGIRIMAN / SHIPMENT SECTION SETELAH PAYMENT --}}
        @if($status === 'paid')
          @if($shipment)
            <div class="mt-3 p-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
              <div>
                <span class="font-black">🚚 Pengiriman Sedang Berjalan:</span>
                Kurir <strong class="text-emerald-950">{{ $shipment['kurir'] }}</strong>
                (Resi: <strong class="text-emerald-950 font-mono">{{ $shipment['resi'] }}</strong>)
                • Status: <span class="px-1.5 py-0.5 rounded bg-emerald-200 text-emerald-900 font-bold capitalize">{{ $shipment['status'] }}</span>
              </div>
              <a href="{{ route('admin.shipments', ['status' => $shipment['status']]) }}"
                 class="px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] text-center transition">
                Lihat di Menu Shipment →
              </a>
            </div>
          @else
            <div class="mt-3 p-2.5 rounded-lg bg-amber-50 border border-amber-300 text-[11px] text-amber-900 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
              <div>
                <span class="font-black text-amber-800">⚠️ Perlu Shipment oleh Admin:</span>
                Pembayaran telah lunas. Pesanan ini wajib dibuatkan shipment oleh admin agar dapat diproses dan dikirim.
              </div>
              <a href="{{ route('admin.shipments', ['order_id' => $id]) }}"
                 class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-black text-[11px] text-center shadow-sm transition">
                🚚 Buat Shipment Sekarang →
              </a>
            </div>
          @endif
        @else
          {{-- FORM VERIFIKASI (APPROVE / REJECT) --}}
          <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-2 items-center">
            <form id="{{ $approveFormId }}" method="POST"
                  action="{{ route('admin.payments.verify', ['id' => $id]) }}"
                  class="md:col-span-2">
              @csrf
              <input type="hidden" name="action" value="approve">
              <input name="note" placeholder="Catatan verifikasi (opsional)"
                     class="w-full h-9 rounded-lg bg-slate-50 border border-slate-200 px-3 text-[11px] outline-none focus:bg-white focus:border-emerald-500">
            </form>

            <div class="flex items-center gap-2 md:justify-end">
              <button type="submit" form="{{ $approveFormId }}"
                      class="h-9 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black transition shadow-sm">
                ✓ Setujui (Approve)
              </button>

              <form method="POST" action="{{ route('admin.payments.verify', ['id' => $id]) }}"
                    onsubmit="return confirm('Apakah Anda yakin ingin menolak pembayaran ini?');">
                @csrf
                <input type="hidden" name="action" value="reject">
                <button type="submit"
                        class="h-9 px-4 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[11px] font-black transition shadow-sm">
                  ✕ Tolak (Reject)
                </button>
              </form>
            </div>
          </div>
        @endif

      </div>
    @empty
      <div class="text-center py-10 bg-white rounded-xl border border-black/10">
        <div class="text-3xl mb-2">💳</div>
        <div class="font-bold text-sm text-slate-700">Belum ada data pembayaran</div>
        <div class="text-xs text-slate-400 mt-1">Pembayaran pelanggan yang masuk akan tampil di sini untuk diverifikasi.</div>
      </div>
    @endforelse
  </div>
</div>
@endsection
