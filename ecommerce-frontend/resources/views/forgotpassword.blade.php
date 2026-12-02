@extends('layouts.auth')
@section('title', 'Lupa Kata Sandi - MAMI')

@section('content')

<div class="w-full max-w-[720px] rounded-2xl overflow-hidden shadow-2xl flex flex-row" style="min-height: 360px;">

  {{-- KIRI: Foto sayuran yang fade ke hijau --}}
  <div
    class="hidden sm:block w-[48%] flex-shrink-0 bg-cover"
    style="
      background-image: url('{{ asset('pictures/BgLogin.png') }}');
      background-position: center center;
      -webkit-mask-image: linear-gradient(to right, black 55%, transparent 100%);
      mask-image: linear-gradient(to right, black 55%, transparent 100%);
      background-color: #92CD84;
    "
    aria-hidden="true"
  ></div>

  {{-- KANAN: Form Lupa Password --}}
  <div class="flex-1 bg-[#92CD84] px-6 py-8 flex flex-col justify-center">

    <h1 class="text-2xl font-extrabold text-[#1a4d1a] leading-tight mb-1">Ubah Kata Sandi</h1>
    <p class="text-[12px] text-gray-700 mb-5">
      Kembali untuk
      <a href="{{ route('login.show') }}" class="font-semibold text-[#1a4d1a] underline underline-offset-2 hover:opacity-75 transition">Masuk</a>
    </p>

    @if (session('status'))
      <div class="mb-3 rounded-xl bg-green-100 text-green-800 px-4 py-2 text-xs">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
      <div class="mb-3 rounded-xl bg-red-100 text-red-800 px-4 py-2 text-xs">
        <ul class="list-disc pl-4 space-y-0.5">
          @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
      @csrf

      <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[13px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />

      <button type="submit"
        class="w-full rounded-xl bg-[#39e75f] hover:bg-[#2ed44f] py-3 font-extrabold text-gray-900 text-[14px] transition shadow">
        Kirim Verifikasi
      </button>

    </form>
  </div>

</div>
@endsection
