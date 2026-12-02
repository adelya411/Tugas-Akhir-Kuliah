@extends('layouts.auth')

@section('content')
<div class="mx-auto max-w-md md:max-w-6xl">

  {{-- Top header (logo + search + icons) --}}
  <div class="flex items-center gap-2">
    <a href="{{ route('products.index') }}" title="Lihat Seluruh Produk" class="h-12 w-12 rounded-full bg-mami-bg2 border border-black/10 overflow-hidden grid place-items-center hover:opacity-80 transition cursor-pointer">
      <img src="{{ asset('pictures/Logo.png') }}" alt="MAMI" class="h-10 w-10 object-contain">
    </a>

    <div class="flex-1">
    </div>

    <div class="flex items-center gap-2">
      @include('components.account-dropdown')
    </div>
  </div>

  <div class="mt-3 h-px bg-black/20"></div>

  <div class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-4">
    {{-- Sidebar --}}
    <aside class="md:col-span-3">
      <div class="rounded-md bg-white/35 border border-black/10 overflow-hidden">
        <div class="px-3 py-2 font-extrabold text-[12px] bg-white/40 border-b border-black/10">Profile</div>
        <div class="p-3 space-y-2 text-[11px]">
          <a href="{{ route('petani.profile') }}"
             class="flex items-center gap-2 {{ request()->routeIs('petani.profile') ? 'text-emerald-800 font-extrabold' : 'text-black/80' }}">
            👤 Akun Saya
          </a>

          <a href="{{ route('petani.address') }}"
             class="flex items-center gap-2 {{ request()->routeIs('petani.address') ? 'text-emerald-800 font-extrabold' : 'text-black/80' }}">
            📍 Alamat
          </a>

          <a href="{{ route('petani.password') }}"
             class="flex items-center gap-2 {{ request()->routeIs('petani.password') ? 'text-emerald-800 font-extrabold' : 'text-black/80' }}">
            🔒 Ubah Kata Sandi
          </a>

          {{-- <a href="{{ route('orders') }}" class="flex items-center gap-2 text-black/80">
            🧾 Pesanan Saya
          </a> --}}

          <a href="{{ route('petani.store') }}" class="flex items-center gap-2 rounded-md text-black/70 hover:bg-white/50">
                🏪 Toko Saya
          </a>

          {{-- <a href="{{ route('products.index') }}" class="flex items-center gap-2 rounded-md text-black/70 hover:bg-white/50">
                🛍️ Produk
          </a> --}}
        </div>
      </div>
    </aside>

    {{-- Main --}}
    <section class="md:col-span-9">
      @yield('profile_content')
    </section>
  </div>

</div>
@endsection
