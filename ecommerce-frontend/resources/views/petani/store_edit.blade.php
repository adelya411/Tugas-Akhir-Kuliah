@extends('petani._layout')

@php $active = 'toko'; @endphp

@section('title', 'MAMI - Edit Toko')
@section('page_label', 'Edit Petani Store Page')

@section('profile_content')
@php
  $storeData = $store ?? [];
  $userData  = $user ?? [];
@endphp


<div class="text-sm font-extrabold flex items-center gap-2">⚙️ Toko Saya</div>

@if (session('status'))
  <div class="mt-3 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">
    {{ session('status') }}
  </div>
@endif
@error('store')
  <div class="mt-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">
    {{ $message }}
  </div>
@enderror

<div class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
  <div class="md:col-span-4 flex flex-col items-center">
    <div class="h-24 w-24 rounded-full bg-white border border-black/10 grid place-items-center text-4xl">👤</div>
    {{-- <button type="button" class="mt-3 h-9 px-4 rounded-md bg-white border border-black/20 text-[12px] font-bold">
      Edit foto
    </button> --}}
  </div>

  <div class="md:col-span-8">
    <form method="POST" action="{{ route('petani.store.update') }}" class="space-y-3">
      @csrf
      @method('PUT')

      <div class="grid grid-cols-12 items-center gap-2">
        <div class="col-span-4 text-[12px] font-bold">Nama Toko</div>
        <input name="nama_toko"
               value="{{ old('nama_toko', $storeData['nama_toko'] ?? '') }}"
               class="col-span-8 h-9 rounded-full bg-white border border-black/20 px-4 outline-none">
      </div>

      <div class="grid grid-cols-12 items-center gap-2">
        <div class="col-span-4 text-[12px] font-bold">Jam Operasional</div>
        <input name="jam_operasional"
               value="{{ old('jam_operasional', $storeData['jam_operasional'] ?? 'Senin - Sabtu, 07.00-17.00') }}"
               class="col-span-8 h-9 rounded-full bg-white border border-black/20 px-4 outline-none">
      </div>

      <div class="pt-3 flex justify-end gap-2">
        <a href="{{ route('petani.store') }}"
           class="h-9 px-5 rounded-md bg-white border border-black/20 text-[12px] font-bold grid place-items-center">
          Nanti Saja
        </a>
        <button type="submit" class="h-9 px-6 rounded-md bg-red-600 hover:bg-red-700 text-white text-[12px] font-extrabold">
          Simpan
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
