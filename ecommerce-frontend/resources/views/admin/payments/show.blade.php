@extends('layouts.guest')
@section('title', 'Admin - Detail Pembayaran')

@section('content')
<div class="mx-auto max-w-md md:max-w-4xl">

  <div class="flex items-center justify-between">
    <a href="{{ route('admin.payments', ['status' => 'submitted']) }}"
       class="h-9 px-4 rounded-md bg-white/70 border border-black/10 text-[11px] font-extrabold grid place-items-center">
      ← Kembali
    </a>

    <div class="text-right">
      <div class="text-[10px] text-black/60">Order</div>
      <div class="text-[12px] font-extrabold">{{ $pay['order_no'] ?? ('#'.$pay['order_id']) }}</div>
    </div>
  </div>

  @if(session('success'))
    <div class="mt-3 rounded-md bg-green-50 border border-green-200 p-2 text-[11px] text-green-700 font-bold">
      {{ session('success') }}
    </div>
  @endif

  @if($errors->any())
    <div class="mt-3 rounded-md bg-white/70 border border-red-200 p-2 text-[11px] text-red-700 font-bold">
      {{ $errors->first() }}
    </div>
  @endif

  @php
    $orderId = $pay['order_id'] ?? null;
    $status = $pay['status'] ?? '-';
    $payStatus = $pay['payment_status'] ?? '-';
    $method = $pay['payment_method'] ?? '-';
    $bank = $pay['pay_info']['bank'] ?? ($pay['bank'] ?? '-');
    $total = (int)($pay['total_harga'] ?? 0);
    $proof = $pay['proof_url'] ?? null; // pastikan ini URL publik di Go
    $payUntil = $pay['pay_until'] ?? null;
  @endphp

  {{-- Ringkasan --}}
  <div class="mt-3 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="grid grid-cols-2 gap-3 text-[10px]">
      <div>
        <div class="text-black/60 font-bold">Status Order</div>
        <div class="text-[11px] font-extrabold">{{ $status }}</div>
      </div>
      <div>
        <div class="text-black/60 font-bold">Payment Status</div>
        <div class="text-[11px] font-extrabold">{{ $payStatus }}</div>
      </div>
      <div>
        <div class="text-black/60 font-bold">Metode</div>
        <div class="text-[11px] font-extrabold">{{ $method }}</div>
      </div>
      <div>
        <div class="text-black/60 font-bold">Bank</div>
        <div class="text-[11px] font-extrabold">{{ $bank }}</div>
      </div>
      <div class="col-span-2">
        <div class="text-black/60 font-bold">Total</div>
        <div class="text-[16px] font-extrabold text-red-700">Rp. {{ number_format($total,0,',','.') }}</div>
        @if($payUntil)
          <div class="mt-1 text-[10px] text-black/60">Pay until: <span class="font-bold">{{ $payUntil }}</span></div>
        @endif
      </div>
    </div>
  </div>

  {{-- Bukti Transfer --}}
  <div class="mt-3 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="flex items-center justify-between">
      <div class="text-[11px] font-extrabold">Bukti Transfer</div>
      @if($proof)
        <a href="{{ $proof }}" target="_blank"
           class="h-8 px-3 rounded-md bg-white/70 border border-black/10 text-[10px] font-extrabold grid place-items-center">
          Buka
        </a>
      @endif
    </div>

    @if(!$proof)
      <div class="mt-2 text-[10px] text-black/60">Belum ada bukti yang diupload.</div>
    @else
      <div class="mt-3 rounded-md bg-white/70 border border-black/10 p-2 grid place-items-center">
        <img src="{{ $proof }}" alt="Bukti Transfer" class="max-h-[420px] w-full object-contain rounded-md">
      </div>
    @endif
  </div>

  {{-- Aksi Verifikasi --}}
  <div class="mt-3 rounded-lg bg-white/35 border border-black/10 p-4">
    <div class="text-[11px] font-extrabold">Aksi Admin</div>

    <form method="POST" action="{{ route('admin.payments.verify', $orderId) }}" class="mt-3 grid gap-2">
      @csrf

      <textarea name="note" rows="2"
        class="w-full rounded-md bg-white/70 border border-black/10 p-2 text-[10px] outline-none"
        placeholder="Catatan (opsional)"></textarea>

      <div class="grid grid-cols-2 gap-2">
        <button type="submit" name="action" value="reject"
          class="h-11 rounded-md bg-white border border-red-300 text-red-700 text-[11px] font-extrabold">
          Tolak
        </button>

        <button type="submit" name="action" value="approve"
          class="h-11 rounded-md bg-red-600 text-white text-[11px] font-extrabold">
          Approve
        </button>
      </div>

      <div class="text-[10px] text-black/60">
        Approve → payment_status jadi <b>paid</b>. Reject → payment_status jadi <b>failed</b>.
      </div>
    </form>
  </div>

</div>
@endsection
