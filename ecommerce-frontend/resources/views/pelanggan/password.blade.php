@extends('pelanggan._layout')
@section('title', 'MAMI - Ganti Password')

@section('profile_content')
<div class="rounded-md bg-white/35 border border-black/10 p-4">
  <div class="text-[12px] font-extrabold flex items-center gap-2">
    🔒 Ganti Password
  </div>

  @if (session('status'))
    <div class="mt-4 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
  @endif
  @error('password')
    <div class="mt-4 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">{{ $message }}</div>
  @enderror

  <form method="POST" action="{{ route('pelanggan.password.update') }}" class="mt-4 space-y-3">
    @csrf
    @method('PUT')

    <div>
      <label class="block text-[11px] font-bold mb-1">Password baru</label>
      <input type="password" name="password" required
        class="w-full rounded-md bg-white/70 border border-black/20 px-3 py-2 outline-none text-[11px]">
    </div>

    <div>
      <label class="block text-[11px] font-bold mb-1">Konfirmasi password baru</label>
      <input type="password" name="password_confirmation" required
        class="w-full rounded-md bg-white/70 border border-black/20 px-3 py-2 outline-none text-[11px]">
    </div>

    <button type="submit" class="w-full md:w-auto rounded-full bg-black text-white px-5 py-2 text-xs font-bold hover:opacity-90">
      Update Password
    </button>
  </form>
</div>
@endsection
