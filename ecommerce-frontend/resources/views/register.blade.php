@extends('layouts.auth')
@section('title', 'Buat Akun Baru - MAMI')

@section('content')

<div class="w-full max-w-[1080px] rounded-2xl overflow-hidden shadow-2xl flex flex-row" style="min-height: 520px;">

  {{-- KIRI: Foto sayuran yang fade ke hijau --}}
  <div
    class="hidden sm:block w-[45%] flex-shrink-0 bg-cover"
    style="
      background-image: url('{{ asset('pictures/BgLogin.png') }}');
      background-position: center center;
      -webkit-mask-image: linear-gradient(to right, black 55%, transparent 100%);
      mask-image: linear-gradient(to right, black 105%, transparent 100%);
      background-color: #92CD84;
    "
    aria-hidden="true"
  ></div>

  {{-- KANAN: Form Daftar --}}
  <div class="flex-1 bg-[#92CD84] px-6 py-8 flex flex-col justify-center">

    <h1 class="text-2xl font-extrabold text-[#1a4d1a] leading-tight mb-1">Buat Akun Baru</h1>
    <p class="text-[12px] text-gray-700 mb-5">
      Sudah punya akun?
      <a href="{{ route('login') }}" class="font-semibold text-[#1a4d1a] underline underline-offset-2 hover:opacity-75 transition">Masuk</a>
    </p>

    @if ($errors->any())
      <div class="mb-3 rounded-xl bg-red-100 text-red-800 px-4 py-2 text-xs">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-2.5">
      @csrf

      {{-- Nama --}}
      <div class="grid grid-cols-2 gap-2">
        <input type="text" name="nama_depan" value="{{ old('nama_depan') }}" placeholder="Nama Awal"
          class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />
        <input type="text" name="nama_belakang" value="{{ old('nama_belakang') }}" placeholder="Nama Belakang"
          class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />
      </div>
      <input type="hidden" name="nama_lengkap" id="nama_lengkap_hidden">

      <input type="text" name="username" value="{{ old('username') }}" placeholder="Username" required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />

      <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />

      <div class="relative">
        <input id="reg-password" type="password" name="password" placeholder="Masukkan Kata Sandi" required
          class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 pr-11 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />
        <button type="button" onclick="togglePwd('reg-password')"
          class="absolute right-3 top-1/2 -translate-y-1/2 text-white/60 hover:text-white transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
          </svg>
        </button>
      </div>

      <select name="jenis_pengguna" required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white outline-none focus:ring-2 focus:ring-green-300 transition">
        <option value="" disabled {{ old('jenis_pengguna') ? '' : 'selected' }}>Pilih jenis pengguna</option>
        <option value="Pelanggan" {{ old('jenis_pengguna')=='Pelanggan' ? 'selected' : '' }}>Pelanggan</option>
        <option value="Petani" {{ old('jenis_pengguna')=='Petani' ? 'selected' : '' }}>Petani</option>
      </select>

      <input type="text" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="No. Telepon" required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition" />

      <textarea name="alamat" placeholder="Alamat" required
        class="w-full rounded-xl bg-[#3a5c38] px-4 py-3 text-[12px] text-white placeholder:text-white/70 outline-none focus:ring-2 focus:ring-green-300 transition resize-none min-h-[70px]">{{ old('alamat') }}</textarea>

      <label class="flex items-center gap-2 text-[12px] text-gray-800 cursor-pointer">
        <input type="checkbox" name="agree_terms" required
          class="h-4 w-4 rounded border-gray-400 bg-white checked:bg-[#1a4d1a] focus:ring-0 transition" />
        Saya menyetujui <a href="#" class="underline text-[#1a4d1a] font-semibold hover:opacity-80">syarat dan ketentuan</a>
      </label>

      <button type="submit"
        class="w-full rounded-xl bg-[#39e75f] hover:bg-[#2ed44f] py-3 font-extrabold text-gray-900 text-[14px] transition shadow">
        Daftar Akun
      </button>

      <div class="flex items-center gap-2 py-0.5">
        <div class="flex-1 h-px bg-gray-500/40"></div>
        <span class="text-[11px] text-gray-600 whitespace-nowrap">Atau Daftar dengan</span>
        <div class="flex-1 h-px bg-gray-500/40"></div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <button type="button"
          class="flex items-center justify-center gap-2 rounded-xl bg-white/90 hover:bg-white py-2.5 text-[12px] font-semibold text-gray-800 shadow transition">
          <img src="https://www.svgrepo.com/show/355037/google.svg" class="h-5 w-5" alt="Google"> Google
        </button>
        <button type="button"
          class="flex items-center justify-center gap-2 rounded-xl bg-gray-900 hover:bg-gray-800 py-2.5 text-[12px] font-semibold text-white shadow transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 fill-white" viewBox="0 0 814 1000">
            <path d="M788.1 340.9c-5.8 4.5-108.2 62.2-108.2 190.5 0 148.4 130.3 200.9 134.2 202.2-.6 3.2-20.7 71.9-68.7 141.9-42.8 61.6-87.5 123.1-155.5 123.1s-85.5-39.5-164-39.5c-76 0-103.7 40.8-165.9 40.8s-105-57.8-155.5-127.4C46 790.7 0 663 0 541.8c0-207.3 135.3-317.5 268.4-317.5 99.8 0 176.1 65.7 233.6 65.7 54.5 0 140.1-69.6 249-69.6zM549.8 143.1c46.2-56.4 79.1-134.3 79.1-212.2 0-10.9-.9-21.8-2.7-30.8-75.3 2.8-164.2 50.3-217.8 112.5-39.5 44.5-81.5 127.5-81.5 207.6 0 12.2 2.2 24.3 3.1 28.1 4.8.6 12.6 1.7 20.4 1.7 68 0 148.9-45.6 199.4-107z"/>
          </svg> Apple
        </button>
      </div>

    </form>
  </div>

</div>

<script>
  document.querySelector('form').addEventListener('submit', function () {
    const d = this.querySelector('[name=nama_depan]').value.trim();
    const b = this.querySelector('[name=nama_belakang]').value.trim();
    document.getElementById('nama_lengkap_hidden').value = (d + ' ' + b).trim();
  });
  function togglePwd(id) {
    const el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
  }
</script>
@endsection
