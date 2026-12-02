@extends('pelanggan._layout')
@section('title', 'MAMI - Akun Saya')

@section('profile_content')
<div class="rounded-xl bg-white/60 border border-black/10 p-6 shadow-sm">
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-2">
      <div class="h-9 w-9 rounded-full bg-white border border-black/10 grid place-items-center">👤</div>
      <div>
        <div class="text-sm font-extrabold">Akun Saya</div>
        <div class="text-[11px] text-black/60">Kelola informasi akun kamu</div>
      </div>
    </div>
  </div>

  <div class="mt-5 grid grid-cols-1 md:grid-cols-20 gap-6 items-start">
    <div class="md:col-span-3 flex justify-center md:justify-start">
      <div class="h-24 w-24 rounded-full bg-white border border-black/10 grid place-items-center text-4xl shadow-sm">
        👤
      </div>
    </div>

    <div class="md:col-span-9">
      @if (session('status'))
        <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">
          {{ session('status') }}
        </div>
      @endif

      @error('profile')
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
          {{ $message }}
        </div>
      @enderror

      <form method="POST" action="{{ route('pelanggan.profile.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        @php
           $gender = trim((string) old('jenis_kelamin', $user['jenis_kelamin'] ?? ''));
        @endphp

        {{-- Field row helper --}}
        <div class="grid grid-cols-12 gap-3 items-center">
          <label class="col-span-12 md:col-span-4 text-[12px] font-bold">Username</label>
          <div class="col-span-12 md:col-span-8">
            <input
              class="w-full h-10 rounded-xl bg-white border border-black/10 px-4 outline-none focus:ring-2 focus:ring-black/10"
              name="username"
              value="{{ old('username', $user['username'] ?? '') }}"
              autocomplete="username"
            >
            @error('username') <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="grid grid-cols-12 gap-3 items-center">
          <label class="col-span-12 md:col-span-4 text-[12px] font-bold">Nama Lengkap</label>
          <div class="col-span-12 md:col-span-8">
            <input
              class="w-full h-10 rounded-xl bg-white border border-black/10 px-4 outline-none focus:ring-2 focus:ring-black/10"
              name="nama_lengkap"
              value="{{ old('nama_lengkap', $user['nama_lengkap'] ?? '') }}"
              autocomplete="name"
            >
            @error('nama_lengkap') <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="grid grid-cols-12 gap-3 items-center">
          <label class="col-span-12 md:col-span-4 text-[12px] font-bold">Email</label>
          <div class="col-span-12 md:col-span-8">
            <input
              class="w-full h-10 rounded-xl bg-white border border-black/10 px-4 outline-none focus:ring-2 focus:ring-black/10"
              name="email"
              value="{{ old('email', $user['email'] ?? '') }}"
              autocomplete="email"
            >
            @error('email') <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        <div class="grid grid-cols-12 gap-3 items-center">
          <label class="col-span-12 md:col-span-4 text-[12px] font-bold">No Telepon</label>
          <div class="col-span-12 md:col-span-8">
            <input
              class="w-full h-10 rounded-xl bg-white border border-black/10 px-4 outline-none focus:ring-2 focus:ring-black/10"
              name="no_telepon"
              value="{{ old('no_telepon', $user['no_telepon'] ?? '') }}"
              autocomplete="tel"
            >
            @error('no_telepon') <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p> @enderror
          </div>
        </div>

        {{-- Jenis Kelamin --}}
        <div class="grid grid-cols-12 gap-3 items-start pt-2">
          <label class="col-span-12 md:col-span-4 text-[12px] font-bold pt-2">Jenis Kelamin</label>

          <div class="col-span-12 md:col-span-8">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
              @foreach (['Laki-laki','Perempuan','Lainnya'] as $opt)
                <label class="flex items-center gap-2 rounded-xl border border-black/10 bg-white px-4 py-3 cursor-pointer hover:bg-black/[0.02]">
                  <input type="radio" name="jenis_kelamin" value="{{ $opt }}" {{ $gender === $opt ? 'checked' : '' }}>
                  <span class="text-[12px] font-semibold">{{ $opt }}</span>
                </label>
              @endforeach
            </div>

            @error('jenis_kelamin')
              <p class="text-red-600 text-[11px] mt-1">{{ $message }}</p>
            @enderror
          </div>
        </div>

        <div class="pt-3 flex justify-end">
          <button class="h-10 px-6 rounded-xl bg-red-600 hover:bg-red-700 text-white text-[12px] font-extrabold shadow-sm">
            Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
