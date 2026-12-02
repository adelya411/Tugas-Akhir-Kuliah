@extends('admin.layout')

@section('admin_content')
<div class="rounded-md bg-white/35 border border-black/10 p-4">
  <div class="text-[12px] font-extrabold">Ringkasan</div>

  <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-2">
    <div class="p-3 rounded-md bg-white/70 border border-black/10">
      <div class="text-[10px] text-black/60 font-bold">Users</div>
      <div class="text-[16px] font-extrabold">{{ $usersCount }}</div>
    </div>

    <div class="p-3 rounded-md bg-white/70 border border-black/10">
      <div class="text-[10px] text-black/60 font-bold">Payments</div>
      <div class="text-[16px] font-extrabold">{{ $paymentsCount }}</div>
    </div>

    <div class="p-3 rounded-md bg-white/70 border border-black/10">
      <div class="text-[10px] text-black/60 font-bold">Shipments</div>
      <div class="text-[16px] font-extrabold">{{ $shipmentsCount }}</div>
    </div>

    <div class="p-3 rounded-md bg-white/70 border border-black/10">
      <div class="text-[10px] text-black/60 font-bold">Ranking rows</div>
      <div class="text-[16px] font-extrabold">{{ $rankingCount }}</div>
    </div>
  </div>

  {{-- <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-2">
    <a href="{{ route('admin.payments') }}" class="h-10 rounded-md bg-red-600 text-white grid place-items-center text-[11px] font-extrabold">
      Verifikasi Payment
    </a>
    <a href="{{ route('admin.shipments') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[11px] font-extrabold">
      Kelola Shipment
    </a>
    <a href="{{ route('admin.users') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[11px] font-extrabold">
      Data Users
    </a>
    <a href="{{ route('admin.ranking.petani') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[11px] font-extrabold">
      Ranking Petani
    </a>
    --}}

  </div>
</div>
@endsection
