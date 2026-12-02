<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>@yield('title', 'MAMI')</title>
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#92CD84] text-slate-900">
  <div class="max-w-[420px] mx-auto min-h-screen flex flex-col">

    {{-- ======================== HEADER ======================== --}}
    <header class="px-3 pt-3 pb-2">
      <div class="flex items-center gap-2">

        {{-- Logo Bulat MAMI --}}
        <a href="{{ route('welcome') }}" class="shrink-0">
          <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI Logo" class="h-11 w-11 rounded-full object-contain">
        </a>

        {{-- Search Bar --}}
        <div class="flex-1 relative">
          <input
            class="w-full h-10 rounded-lg bg-[#D9D9D9] border border-black/15 pl-3 pr-10 text-sm outline-none placeholder:text-black/50 focus:ring-1 focus:ring-[#3A7A2F] transition"
            placeholder="Cari Produk"
          />
          <div class="absolute right-2.5 top-1/2 -translate-y-1/2 text-black/60">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/>
            </svg>
          </div>
        </div>

        {{-- Ikon Keranjang --}}
        <a href="#" class="h-10 w-10 rounded-lg bg-[#D9D9D9] border border-black/15 grid place-items-center hover:bg-[#c8c8c8] transition shrink-0" aria-label="Keranjang">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-slate-800" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13l-1.2 6h13.4M7 13h10M9 21a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm10 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" />
          </svg>
        </a>

        {{-- Ikon Profil / Menu --}}
        <a href="{{ route('login') }}" class="h-10 w-10 rounded-lg bg-slate-900 border border-black/20 grid place-items-center hover:bg-slate-700 transition shrink-0" aria-label="Akun">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
          </svg>
        </a>

      </div>

      {{-- Garis Pemisah --}}
      <div class="border-b border-black/20 mt-2.5"></div>
    </header>

    {{-- ======================== CONTENT ======================== --}}
    <main class="flex-1 px-3 pb-6">
      @yield('content')
    </main>

    {{-- ======================== FOOTER ======================== --}}
    <footer class="bg-[#5E9B52] text-white">
      <div class="px-4 py-6 text-center">

        {{-- Brand --}}
        <div class="text-sm font-extrabold tracking-widest text-white mb-1">MAMI</div>

        {{-- Tagline --}}
        <p class="text-[10px] text-white/90 mb-4">
          Marketplace jual beli bahan pertanian lokal
        </p>

        {{-- Alamat --}}
        <p class="text-[10px] text-white/80 leading-relaxed mb-4">
          Jorong XII Kampuang Nagari Canduang Koto Laweh<br>
          Kecamatan Candung Kabupaten Agam Provinsi Sumatera Barat<br>
          Indonesia
        </p>

        {{-- Links --}}
        <div class="flex justify-center gap-5 text-[10px] font-semibold text-white/90">
          <a href="#" class="hover:underline">Hubungi Kami</a>
          <a href="{{ route('welcome') }}" class="hover:underline">Beranda</a>
          <a href="mailto:marapimillenial@gmail.com" class="hover:underline">marapimillenial@gmail.com</a>
        </div>
      </div>

      {{-- Copyright --}}
      <div class="bg-[#4A7F3C] py-2.5 text-center">
        <span class="text-[10px] font-bold text-white/90 tracking-wide">2025 @ mami</span>
      </div>
    </footer>

  </div>
</body>
</html>
