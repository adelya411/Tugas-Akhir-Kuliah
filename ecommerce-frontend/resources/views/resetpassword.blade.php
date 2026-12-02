@extends('layouts.auth')
@section('title', 'Reset Password - MAMI')

@section('content')
  <div class="w-full max-w-5xl overflow-hidden rounded-xl shadow-2xl">
    <div class="grid grid-cols-1 md:grid-cols-2">

      {{-- LEFT: gambar --}}
      <div
        class="min-h-[240px] md:min-h-[420px] bg-cover bg-left"
        style="background-image: url('{{ asset('pictures/BgLogin.png') }}');"
      ></div>

      {{-- RIGHT: form --}}
      <div class="bg-[#A6E3A1] p-8 md:p-12 flex items-center">
        <div class="w-full max-w-md mx-auto">
          <h1 class="text-2xl md:text-3xl font-extrabold text-[#1a3d1a] text-center">
            Ubah Kata Sandi
          </h1>

          <p class="mt-2 text-center text-sm text-slate-800">
            Kembali Untuk
            <a href="{{ route('login.show') }}" class="font-bold text-[#0f5132] hover:underline">
              Masuk
            </a>
          </p>

          {{-- error validasi --}}
          @if ($errors->any())
            <div class="mt-6 rounded-md bg-red-100 p-3 text-sm text-red-800 ring-1 ring-red-200">
              <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ old('email', $email ?? '') }}">

            <input
              type="password"
              name="password"
              placeholder="Masukkan Kata Sandi Baru"
              required
              class="w-full rounded-md bg-[#2c2c2c] px-4 py-3 text-sm text-white placeholder:text-white/60 outline-none ring-1 ring-black/10 focus:ring-2 focus:ring-green-700"
            />

            <input
              type="password"
              name="password_confirmation"
              placeholder="Verifikasi Kata Sandi Baru"
              required
              class="w-full rounded-md bg-[#2c2c2c] px-4 py-3 text-sm text-white placeholder:text-white/60 outline-none ring-1 ring-black/10 focus:ring-2 focus:ring-green-700"
            />

            <button
              type="submit"
              class="w-full rounded-md bg-[#00c853] py-3 font-bold text-white hover:bg-[#00b94d] transition"
            >
              Ubah Kata Sandi
            </button>

            <div class="mt-6 text-center">
              <a href="{{ route('welcome') }}" class="text-xs text-slate-700 hover:underline">
                ← Kembali ke Beranda
              </a>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
@endsection
