@extends('layouts.auth')
@section('title', 'Masuk - MAMI')

@section('content')

{{-- Card wrapper: rounded, centered, shadow --}}
<div class="w-full max-w-[720px] rounded-2xl overflow-hidden shadow-2xl flex flex-row" style="min-height: 420px;">

  {{-- KIRI: Foto sayuran yang fade ke hijau --}}
  <div
    class="hidden sm:block w-[48%] flex-shrink-0 bg-cover"
    style="
      background-image: url('{{ asset('pictures/BgLogin.png') }}');
      background-position: center center;
      -webkit-mask-image: linear-gradient(to right, black 55%, transparent 100%);
      mask-image: linear-gradient(to right, black 105%, transparent 100%);
      background-color: #92CD84;
    "
    aria-hidden="true"
  ></div>

  {{-- KANAN: Form area hijau --}}
  <div class="flex-1 bg-[#92CD84] px-6 py-8 flex flex-col justify-center">

    {{-- Judul --}}
    <h1 class="text-2xl font-extrabold text-[#1a4d1a] leading-tight mb-1">Masuk</h1>

    {{-- Subtitle --}}
    <p class="text-[12px] text-gray-700 mb-5">
      Belum mempunyai akun?
      <a href="{{ route('register') }}" class="font-semibold text-[#1a4d1a] underline underline-offset-2 hover:opacity-75 transition">Daftar</a>
    </p>

    {{-- Errors --}}
    @if ($errors->any())
      <div class="mb-4 rounded-xl bg-red-100 text-red-800 px-4 py-2 text-xs">
        {{ $errors->first() }}
      </div>
    @endif
    @if (session('status'))
      <div class="mb-4 rounded-xl bg-green-100 text-green-800 px-4 py-2 text-xs">
        {{ session('status') }}
      </div>
    @endif

    <form method="POST" action="{{ route('login.perform') }}" class="space-y-3">
      @csrf

      {{-- Username / Email field --}}
      <input
        type="text"
        name="username"
        value="{{ old('username') }}"
        placeholder="Email"
        required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[13px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition"
      />

      {{-- Kata Sandi --}}
      <div class="relative">
        <input
          id="login-password"
          type="password"
          name="password"
          placeholder="Masukkan Kata Sandi"
          required
          class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 pr-11 text-[13px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition"
        />
        <button type="button" onclick="togglePwd('login-password')"
          class="absolute right-3 top-1/2 -translate-y-1/2 text-white/60 hover:text-white transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
          </svg>
        </button>
      </div>

      {{-- Ingat saya & Lupa password --}}
      <div class="flex items-center justify-between text-[12px]">
        <label class="inline-flex items-center gap-1.5 text-gray-800 cursor-pointer select-none">
          <input type="checkbox" name="remember"
            class="h-4 w-4 rounded border-gray-400 bg-white checked:bg-[#1a4d1a] focus:ring-0 transition" />
          Ingatkan
        </label>
        <a href="{{ route('password.request') }}" class="text-[#1a4d1a] font-semibold hover:underline">
          Lupa Kata Sandi?
        </a>
      </div>

      {{-- Tombol masuk --}}
      <button type="submit"
        class="w-full rounded-xl bg-[#39e75f] hover:bg-[#2ed44f] py-3 font-extrabold text-gray-900 text-[14px] transition shadow">
        Masuk
      </button>

      {{-- Divider --}}
      <div class="flex items-center gap-2 py-0.5">
        <div class="flex-1 h-px bg-gray-500/40"></div>
        <span class="text-[11px] text-gray-600 whitespace-nowrap">Atau Masuk dengan</span>
        <div class="flex-1 h-px bg-gray-500/40"></div>
      </div>

      {{-- Social buttons --}}
      <div class="grid grid-cols-2 gap-3">
        <button type="button"
          class="flex items-center justify-center gap-2 rounded-xl bg-white/90 hover:bg-white py-2.5 text-[13px] font-semibold text-gray-800 shadow transition">
          <img src="https://www.svgrepo.com/show/355037/google.svg" class="h-5 w-5" alt="Google">
          Google
        </button>
        <button type="button"
          class="flex items-center justify-center gap-2 rounded-xl bg-gray-900 hover:bg-gray-800 py-2.5 text-[13px] font-semibold text-white shadow transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-white" viewBox="0 0 814 1000">
            <path d="M788.1 340.9c-5.8 4.5-108.2 62.2-108.2 190.5 0 148.4 130.3 200.9 134.2 202.2-.6 3.2-20.7 71.9-68.7 141.9-42.8 61.6-87.5 123.1-155.5 123.1s-85.5-39.5-164-39.5c-76 0-103.7 40.8-165.9 40.8s-105-57.8-155.5-127.4C46 790.7 0 663 0 541.8c0-207.3 135.3-317.5 268.4-317.5 99.8 0 176.1 65.7 233.6 65.7 54.5 0 140.1-69.6 249-69.6zM549.8 143.1c46.2-56.4 79.1-134.3 79.1-212.2 0-10.9-.9-21.8-2.7-30.8-75.3 2.8-164.2 50.3-217.8 112.5-39.5 44.5-81.5 127.5-81.5 207.6 0 12.2 2.2 24.3 3.1 28.1 4.8.6 12.6 1.7 20.4 1.7 68 0 148.9-45.6 199.4-107z"/>
          </svg>
          Apple
        </button>
      </div>

    </form>
  </div>

</div>

<script>
  function togglePwd(id) {
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
  }
</script>
@endsection
