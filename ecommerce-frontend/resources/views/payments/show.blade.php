@extends('layouts.auth')
@section('title', 'MAMI - Pembayaran')

@section('content')
<div class="mx-auto max-w-md md:max-w-4xl">

  {{-- Header --}}
  <div class="flex items-center justify-between">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-11 w-11 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-9 w-9 object-contain">
    </a>

    <div class="flex items-center gap-2">
      <a href="{{ route('orders') }}" class="h-11 px-4 rounded-md bg-white/25 border border-black/10 grid place-items-center text-[11px] font-extrabold" title="Pesanan Saya">
        Pesanan
      </a>
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  {{-- Card status --}}
  <div class="mt-4 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="flex items-start gap-3">
      <div class="h-10 w-10 rounded-full bg-red-600 text-white grid place-items-center text-lg">⏳</div>
      <div class="flex-1">
        <div class="text-[12px] font-extrabold">Menunggu Pembayaran</div>
        <div class="mt-1 text-[10px] text-black/70">
          Selesaikan pembayaran sebelum:
          <span class="font-extrabold text-red-700">{{ $payUntil }}</span>
        </div>
      </div>
      <div class="text-right">
        <div class="text-[10px] text-black/60">No. Pesanan</div>
        <div class="text-[11px] font-extrabold">{{ $orderNo }}</div>
      </div>
    </div>
  </div>

  {{-- Total --}}
  <div class="mt-3 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="flex items-center justify-between">
      <div>
        <div class="text-[10px] text-black/70 font-bold">Total Pembayaran</div>
        <div class="text-[16px] font-extrabold text-red-700">
          Rp. {{ number_format($order->total,0,',','.') }}
        </div>
      </div>

      <button type="button"
        class="h-10 px-4 rounded-md bg-white/70 border border-black/10 text-[11px] font-extrabold"
        onclick="copyText('{{ $order->total }}')">
        Salin Nominal
      </button>
    </div>
  </div>

  {{-- Card Pembayaran Otomatis Midtrans (Gateway) --}}
  <div class="mt-3 rounded-lg bg-emerald-50 border border-emerald-300 p-4 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div class="flex items-center gap-2">
        <span class="text-2xl">💳</span>
        <div>
          <div class="text-[12px] font-black text-emerald-900">Bayar Otomatis (Midtrans Gateway)</div>
          <div class="text-[10px] text-emerald-700">QRIS, GoPay, ShopeePay, Virtual Account BCA/BRI/BNI/Mandiri</div>
        </div>
      </div>
      <button type="button" id="pay-button"
        onclick="payWithMidtrans()"
        class="h-10 px-5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black shadow-sm flex items-center justify-center gap-1.5 transition shrink-0">
        <span>⚡</span> Bayar Otomatis
      </button>
    </div>
    <div class="mt-2.5 text-[10px] text-emerald-800 bg-white/80 rounded-md p-2 border border-emerald-200 leading-relaxed">
      ✨ <strong>Verifikasi Instan:</strong> Tidak perlu upload foto transfer! Status pesanan otomatis berubah jadi <strong>Paid</strong> dalam hitungan detik setelah Anda bayar.
    </div>
  </div>

  {{-- Metode pembayaran --}}
  <div class="mt-3 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="text-[11px] font-extrabold">Metode Pembayaran</div>

    @if($order->payment_method === 'transfer')
      <div class="mt-3 rounded-md bg-white/70 border border-black/10 p-3">
        <div class="flex items-center justify-between">
          <div class="text-[11px] font-extrabold">Transfer Bank {{ $order->bank }}</div>
          <div class="text-[10px] font-bold text-black/60">Manual</div>
        </div>

        <div class="mt-3 grid gap-2 text-[10px]">
          <div class="flex items-center justify-between">
            <span class="text-black/60 font-bold">Nama Rekening</span>
            <span class="font-extrabold">{{ $payInfo['account_name'] }}</span>
          </div>

          <div class="flex items-center justify-between">
            <span class="text-black/60 font-bold">No Rekening</span>
            <span class="font-extrabold">{{ $payInfo['account_no'] }}</span>
          </div>

          <div class="flex items-center justify-between">
            <span class="text-black/60 font-bold">Bank</span>
            <span class="font-extrabold">{{ $payInfo['bank'] }}</span>
          </div>

          <div class="mt-2 flex gap-2">
            <button type="button"
              class="h-10 flex-1 rounded-md bg-white border border-black/10 text-[11px] font-extrabold"
              onclick="copyText('{{ $payInfo['account_no'] }}')">
              Salin Rekening
            </button>

            <button type="button"
              class="h-10 flex-1 rounded-md bg-white border border-black/10 text-[11px] font-extrabold"
              onclick="copyText('{{ $orderNo }}')">
              Salin No Pesanan
            </button>
          </div>
        </div>

        <div class="mt-3 text-[10px] text-black/70 leading-relaxed">
          <div class="font-extrabold">Instruksi:</div>
          <ol class="list-decimal pl-5 mt-1 space-y-1">
            <li>Transfer sesuai nominal total.</li>
            <li>Simpan bukti transfer.</li>
            <li>Klik tombol <span class="font-extrabold">Upload Bukti</span> di bawah.</li>
          </ol>
        </div>
      </div>

    @else
      <div class="mt-3 rounded-md bg-white/70 border border-black/10 p-3">
        <div class="text-[11px] font-extrabold">E-Wallet</div>
        <div class="mt-2 text-[10px] text-black/70">
          (Integrasi payment gateway diperlukan untuk QR/redirect.)
        </div>

        @if(!empty($payInfo['qr_url']))
          <div class="mt-3 rounded-md bg-white border border-black/10 p-3 grid place-items-center">
            <img src="{{ $payInfo['qr_url'] }}" alt="QR" class="h-44 w-44 object-contain">
          </div>
          <div class="mt-2 text-[10px] text-black/70 text-center">
            Scan QR untuk bayar.
          </div>
        @endif
      </div>
    @endif
  </div>

  {{-- Upload bukti / cek status --}}
  <div class="mt-3 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="text-[11px] font-extrabold">Konfirmasi Pembayaran</div>

    @if($order->payment_method === 'transfer')
      <form class="mt-3" method="POST" action="{{ route('payment.confirm', $order->id) }}" enctype="multipart/form-data">
        @csrf

        <div class="grid gap-2">
          <input type="file" name="file" accept="image/*"
            class="w-full h-11 rounded-md bg-white/70 border border-black/10 p-2 text-[10px]">

          <button type="submit"
            class="h-11 rounded-md bg-red-600 text-white font-extrabold">
            Upload Bukti Transfer
          </button>
        </div>

        <div class="mt-2 text-[10px] text-black/60">
          Bukti transfer akan diverifikasi admin.
        </div>
      </form>
    @else
      <div class="mt-3 text-[10px] text-black/70">
        Pembayaran akan terdeteksi otomatis setelah sukses.
      </div>
    @endif
  </div>

  {{-- Footer actions --}}
  <div class="mt-4 flex gap-2">
    <a href="{{ route('orders') }}"
       class="h-11 flex-1 rounded-md bg-white/70 border border-black/10 text-[11px] font-extrabold grid place-items-center">
      Lihat Pesanan
    </a>
    <a href="{{ route('products.index') }}"
       class="h-11 flex-1 rounded-md bg-white/70 border border-black/10 text-[11px] font-extrabold grid place-items-center">
      Belanja Lagi
    </a>
  </div>

</div>

<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('services.midtrans.client_key', 'SB-Mid-client-MAMI-Sandbox123') }}"></script>
<script>
  function copyText(text){
    navigator.clipboard.writeText(text);
    alert('Berhasil disalin');
  }

  function payWithMidtrans() {
    const btn = document.getElementById('pay-button');
    if (!btn) return;
    btn.disabled = true;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<span>⏳</span> Menyiapkan...';

    fetch("{{ route('payment.snap', $order->id) }}")
      .then(res => res.json())
      .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;

        if (data.snap_token) {
          if (window.snap && window.snap.pay) {
            window.snap.pay(data.snap_token, {
              onSuccess: function(result) {
                alert('Pembayaran Berhasil!');
                window.location.href = "{{ route('orders') }}";
              },
              onPending: function(result) {
                alert('Menunggu penyelesaian pembayaran.');
                window.location.reload();
              },
              onError: function(result) {
                alert('Pembayaran gagal: ' + (result.status_message || 'Terjadi kendala'));
              },
              onClose: function() {
                console.log('Popup ditutup pengguna');
              }
            });
          } else if (data.redirect_url) {
            window.location.href = data.redirect_url;
          }
        } else if (data.redirect_url) {
          window.location.href = data.redirect_url;
        } else {
          alert('Gagal memuat sesi Midtrans: ' + (data.error || 'Server tidak merespons'));
        }
      })
      .catch(err => {
        btn.disabled = false;
        btn.innerHTML = originalText;
        alert('Terjadi kesalahan koneksi ke server gateway.');
      });
  }
</script>
@endsection
