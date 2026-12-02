<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>@yield('title', 'MAMI - Marketplace Bahan Pertanian Lokal')</title>
  <meta name="description" content="MAMI — Marketplace jual beli bahan pertanian lokal, langsung dipetik dari kebun petani, segar dan berkualitas.">
  @vite(['resources/css/app.css','resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#92CD84] text-slate-900">
  {{-- ======================== CONTENT ======================== --}}
  <main class="mx-auto max-w-4xl px-4 md:px-6 py-8">
    @yield('content')
  </main>

  {{-- ======================== FOOTER ======================== --}}
  <footer class="bg-[#5E9B52] text-white mt-4">
    <div class="max-w-4xl mx-auto px-4 md:px-6 py-8 text-center">

      {{-- Brand --}}
      <div class="text-base font-extrabold tracking-widest text-white mb-1.5">MAMI</div>

      {{-- Tagline --}}
      <p class="text-[11px] text-white/90 mb-5">
        Marketplace jual beli bahan pertanian lokal
      </p>

      {{-- Alamat --}}
      <p class="text-[11px] text-white/80 leading-relaxed mb-6">
        Jorong XII Kampuang Nagari Canduang Koto Laweh<br>
        Kecamatan Candung Kabupaten Agam Provinsi Sumatera Barat<br>
        Indonesia
      </p>

      {{-- Links --}}
      <div class="flex flex-wrap items-center justify-center gap-6 text-[11px] font-semibold text-white/90">
        <a href="#" class="hover:underline transition">Hubungi Kami</a>
        <a href="{{ route('welcome') }}" class="hover:underline transition">Beranda</a>
        <a href="mailto:marapimillenial@gmail.com" class="hover:underline transition">marapimillenial@gmail.com</a>
      </div>
    </div>

    {{-- Copyright Bar --}}
    <div class="border-t border-black/15 py-2.5 text-center bg-[#4A7F3C]">
      <span class="text-[11px] font-bold text-white/90 tracking-wide">2025 @ mami</span>
    </div>
  </footer>

</body>
</html>
