@extends('pelanggan._layout')
@section('title', 'MAMI - Alamat')

@section('profile_content')
<div class="rounded-md bg-white/35 border border-black/10 p-4">

  <div class="flex items-center justify-between gap-3">
    <div class="text-[12px] font-extrabold flex items-center gap-2">
      📍 Alamat Saya
    </div>

    <a href="{{ route('pelanggan.address.edit') }}"
       class="h-8 px-3 rounded-md bg-red-600 text-white text-[11px] font-extrabold grid place-items-center hover:bg-red-700 transition">
      Ubah
    </a>
  </div>

  @if (session('status'))
    <div class="mt-4 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
  @endif

  @error('alamat')
    <div class="mt-4 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">{{ $message }}</div>
  @enderror

  <div class="mt-4 bg-white/70 border border-black/15 rounded-md p-3">
    <div class="text-[12px] font-extrabold text-black">
      {{ $user['nama_lengkap'] ?? '-' }}
      <span class="text-black/60 font-normal"> | {{ $user['no_telepon'] ?? '-' }}</span>
    </div>

    <div class="mt-1 text-[11px] text-black/70 break-words">
      {{ $user['alamat'] ?? 'Alamat belum diisi' }}
    </div>
  </div>

</div>
@endsection
