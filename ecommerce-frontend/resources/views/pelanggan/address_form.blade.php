@extends('pelanggan._layout')
@section('title', 'MAMI - Alamat Baru')

@section('profile_content')
<div class="rounded-md bg-white/35 border border-black/10 p-4">
  <div class="text-[12px] font-extrabold flex items-center gap-2">
    📍 Alamat Baru
  </div>

  @if($errors->any())
    <div class="mt-4 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">
      Mohon cek kembali input.
    </div>
  @endif

  <form method="POST" action="{{ route('pelanggan.address.update') }}" class="mt-4 space-y-3">
    @csrf
    @method('PUT')

    {{-- Karena backend cuma punya 1 kolom alamat, semua field desain 2 digabung jadi teks alamat --}}
    <div>
      <label class="block text-[11px] font-bold mb-2">Alamat</label>
      <textarea name="alamat" required
        class="w-full rounded-xl bg-white/80 border border-black/20 px-3 py-2 outline-none min-h-[140px] text-[11px]"
        placeholder="Contoh: Jalan..., Kecamatan..., Kelurahan/Desa..., RT/RW..., Detail lainnya...">{{ old('alamat', $user['alamat'] ?? '') }}</textarea>

      @error('alamat')
        <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p>
      @enderror
    </div>

    <div class="pt-2 flex justify-end gap-2">
      <a href="{{ route('pelanggan.address') }}"
         class="h-8 px-4 rounded-md bg-white border border-black/20 text-[11px] font-bold grid place-items-center">
        Nanti Saja
      </a>

      <button class="h-8 px-5 rounded-md bg-red-600 text-white text-[11px] font-extrabold hover:bg-red-700">
        Simpan
      </button>
    </div>
  </form>
</div>
@endsection
