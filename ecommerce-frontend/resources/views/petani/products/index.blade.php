@extends('petani._layout')

@php $active = 'toko'; @endphp

@section('title', 'MAMI - Produk Toko')
@section('page_label', 'Petani Produk Store Page')

@section('profile_content')
@php
  $store    = $store ?? null;
  $user     = $user ?? [];
  $products = $products ?? [];

  $hasStore = !is_null($store);

  // Store
  $namaToko = $store['nama_toko'] ?? 'TOKO SAYA';
  $jam      = $store['jam_operasional'] ?? 'Senin-Sabtu, 08.00-17.00';

  // User (alamat/telp ada di user)
  $alamat = $user['alamat'] ?? 'Alamat belum diisi';
  $telp   = $user['no_telepon'] ?? 'Nomor belum diisi';

  // UI states
  $q    = request('q', '');
  $tab  = request('tab', 'terkait');
  $sort = request('sort', 'harga');

  $tabs = [
    'terkait'  => 'Terkait',
    'terlaris' => 'Terlaris',
    'terbaru'  => 'Terbaru',
  ];

  //foto
  $backendBase = rtrim(config('services.backend.base_url'), '/');

  $imgUrl = function ($p) use ($backendBase) {
    $raw = $p['image']
        ?? $p['foto_produk']
        ?? $p['foto']
        ?? $p['thumbnail']
        ?? null;

    if (!$raw) return null;

    // kalau sudah absolute (http/https) biarkan
    if (preg_match('~^https?://~i', $raw)) return $raw;

    // kalau mulai dengan "/" anggap path dari backend
    if (str_starts_with($raw, '/')) return $backendBase . $raw;

    // fallback: anggap relative path
    return $backendBase . '/' . $raw;
  };
@endphp

{{-- Alerts --}}
@if (session('status'))
  <div class="mb-3 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">
    {{ session('status') }}
  </div>
@endif

@error('product')
  <div class="mb-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">
    {{ $message }}
  </div>
@enderror

{{-- Header Store --}}
<div class="bg-white/0">
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div class="flex items-start gap-4">
      <div class="h-16 w-16 rounded-full bg-white/80 border border-black/10 grid place-items-center overflow-hidden shadow-sm">
        @if(!empty($store['avatar']))
          <img src="{{ $store['avatar'] }}" class="h-full w-full object-cover" alt="avatar">
        @else
          <span class="text-2xl">🧺</span>
        @endif
      </div>

      <div class="text-black leading-tight">
        <div class="font-extrabold text-lg uppercase">
          {{ $namaToko }}
        </div>

        <div class="text-[11px] text-black/70 mt-1">
          {{ $store['status'] ?? ($hasStore ? 'Aktif' : 'Default') }}
          @if(!empty($store['last_active']))
            | {{ $store['last_active'] }}
          @endif
        </div>

        <div class="mt-2 text-[12px] text-black/70 flex flex-col gap-1">
          <div class="flex items-center gap-2">
            📍 <span>{{ $alamat }}</span>
          </div>
          <div class="flex items-center gap-2">
            📞 <span>{{ $telp }}</span>
          </div>
          <div class="flex items-center gap-2">
            🗓️ <span>{{ $jam }}</span>
          </div>
        </div>
      </div>
    </div>

    <div class="flex items-center gap-2">
      <a href="{{ route('petani.store') }}"
         class="h-9 px-5 rounded-md bg-white/70 border border-black/10 text-[12px] font-extrabold grid place-items-center hover:bg-white transition">
        Toko Saya
      </a>

      <a href="{{ route('petani.product.create') }}"
         class="h-9 px-5 rounded-md bg-red-600 hover:bg-red-700 text-white text-[12px] font-extrabold grid place-items-center transition shadow-sm">
        + Tambah Produk
      </a>
    </div>
  </div>
</div>

<div class="mt-5 border-t border-black/10"></div>

{{-- Search + Filters Row --}}
<div class="mt-4 flex flex-col gap-3">
  {{-- Search bar --}}
  <form method="GET" action="{{ route('petani.products.index') }}" class="flex items-center gap-2">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <input type="hidden" name="sort" value="{{ $sort }}">

    <div class="flex-1 relative">
      <input
        type="text"
        name="q"
        value="{{ $q }}"
        placeholder="Cari Produk"
        class="w-full h-9 rounded-md bg-white/70 border border-black/10 px-3 pr-10 text-[12px] outline-none focus:bg-white transition"
      />
      <button type="submit"
              class="absolute right-2 top-1/2 -translate-y-1/2 h-7 w-8 rounded-md bg-white border border-black/10 grid place-items-center hover:bg-white/80 transition"
              aria-label="Cari">
        🔍
      </button>
    </div>
  </form>

  {{-- Tabs + Sort --}}
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
    <div class="flex items-center gap-2 text-[12px] text-black/80">
      <span class="font-bold">Urutkan</span>
      <div class="flex items-center gap-2 flex-wrap">
        @foreach($tabs as $key => $label)
          <a href="{{ request()->fullUrlWithQuery(['tab' => $key]) }}"
             class="px-3 h-8 rounded-full border border-black/10 grid place-items-center
              {{ $tab === $key ? 'bg-white/80 font-extrabold' : 'bg-white/50 hover:bg-white/70' }}">
            {{ $label }}
          </a>
        @endforeach
      </div>
    </div>

    <form method="GET" action="{{ route('petani.products.index') }}" class="flex items-center gap-2">
      <input type="hidden" name="q" value="{{ $q }}">
      <input type="hidden" name="tab" value="{{ $tab }}">

      <select name="sort"
        onchange="this.form.submit()"
        class="h-8 rounded-full bg-white/70 border border-black/10 px-3 text-[12px] outline-none">
        <option value="harga_asc"  {{ request('sort')==='harga_asc' ? 'selected' : '' }}>Harga Terendah</option>
        <option value="harga_desc" {{ request('sort')==='harga_desc' ? 'selected' : '' }}>Harga Tertinggi</option>
    </select>

    </form>
  </div>
</div>

{{-- Grid Produk --}}
<div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
  @forelse($products as $p)
    @php
      $id    = $p['id'] ?? $p['ID'] ?? null;
      $nama  = $p['nama'] ?? '-';
      $kat   = $p['kategori'] ?? '-';
      $harga = (int)($p['harga'] ?? 0);

      $img = $p['image']
          ?? $p['foto_produk']
        //   ?? $p['foto']
          ?? null;

      $stok     = (int)($p['stok'] ?? 0);
      $terjual  = (int)($p['terjual'] ?? 0);
      $dilihat  = (int)($p['dilihat'] ?? 0);
      $favorite = (int)($p['favorite'] ?? 0);
    @endphp

    <div class="rounded-xl border border-black/10 bg-white/35 p-3">
      <div class="flex items-start gap-3">
        <div class="h-16 w-16 rounded-lg bg-white/80 border border-black/10 grid place-items-center overflow-hidden">
          @php $img = $imgUrl($p); @endphp
            @if($img)
            <img
                src="{{ $img }}"
                class="h-full w-full object-cover"
                alt="produk"
                loading="lazy"
                onerror="this.onerror=null;this.style.display='none';this.parentElement.classList.add('text-xl');this.parentElement.innerHTML='🧅';"
            >
            @else
            🧅
            @endif
        </div>

        <div class="flex-1">
          <div class="font-extrabold text-[12px]">{{ $nama }}</div>
          <div class="text-[11px] text-black/60">{{ $kat }}</div>
          <div class="text-[11px] font-extrabold text-red-600 mt-1">
            Rp {{ number_format($harga, 0, ',', '.') }}
          </div>
        </div>

        @php
          $kategoriCf = $p['kategori_cf'] ?? 'Perlu pengecekan lebih lanjut';
          $isLayak = in_array($kategoriCf, ['Layak jual', 'Sangat layak dijual']);
        @endphp
      </div>

      {{-- Status Kelayakan Toko --}}
      <div class="mt-2.5 pt-2 border-t border-black/5">
        @if($isLayak)
          <div class="flex items-center gap-1.5 text-[11px] font-black text-emerald-700">
            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
            Layak Jual (Aktif di Pelanggan)
          </div>
        @else
          <div class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-[10px] text-amber-900">
            <div class="font-black flex items-center gap-1 text-amber-800 text-[11px]">
              ⚠️ Perlu Pengecekan Lebih Lanjut
            </div>
            <div class="mt-0.5 text-amber-700 leading-tight">
              Belum tampil di katalog pelanggan. Silakan ubah data & input kembali, atau batalkan/hapus produk ini.
            </div>
          </div>
        @endif
      </div>

      <div class="mt-2 text-[10px] text-black/70 grid grid-cols-2 gap-1">
        <div>Stok : {{ $stok }}</div>
        <div>Terjual : {{ $terjual }}</div>
        <div>Dilihat : {{ $dilihat }}</div>
        <div>Favorite : {{ $favorite }}</div>
      </div>

      {{-- Action Buttons (Ubah & Hapus/Batalkan) --}}
      <div class="mt-3 pt-2 border-t border-black/5 flex items-center justify-end gap-2">
        @php $pid = $p['id'] ?? $p['ID'] ?? null; @endphp
        @if($pid)
          <a href="{{ route('petani.product.edit', $pid) }}"
             class="h-7 px-3 rounded-md bg-white border border-black/20 text-[11px] font-bold text-slate-700 grid place-items-center hover:bg-slate-100 transition shadow-sm">
            ✏️ Ubah
          </a>

          <form method="POST" action="{{ route('petani.product.destroy', $pid) }}"
                onsubmit="return confirm('Apakah Anda yakin ingin membatalkan/menghapus produk \'{{ addslashes($nama) }}\'?');"
                class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="h-7 px-2.5 rounded-md bg-red-50 border border-red-200 text-red-600 text-[11px] font-bold hover:bg-red-100 transition shadow-sm">
              🗑️ Batalkan / Hapus
            </button>
          </form>
        @endif
      </div>
    </div>
  @empty
    <div class="col-span-full">
      <div class="bg-white/60 border border-black/10 rounded-lg p-4 text-[12px] text-black/70">
        Belum ada produk.
      </div>
    </div>
  @endforelse
</div>

{{-- Footer kecil seperti mockup --}}
<div class="mt-10 text-center text-[11px] text-white/90">
  <div class="font-extrabold">MAMI</div>
  <div class="text-white/80 mt-1">
    Marketplace jual beli bahan pertanian lokal
  </div>
  <div class="text-white/70 mt-1">
    Jorong XII Kampung Nagari Canduang Koto Lawah<br>
    Kecamatan Canduang Kabupaten Agam Provinsi Sumatera Barat<br>
    Indonesia
  </div>

  <div class="mt-4 flex items-center justify-center gap-6 text-white/80">
    <a href="#" class="hover:text-white">Hubungi Kami</a>
    <a href="#" class="hover:text-white">Beranda</a>
    <a href="mailto:marapimillenia@gmail.com" class="hover:text-white">marapimillenia@gmail.com</a>
  </div>

  <div class="mt-4 text-white/70">
    2026 © mami
  </div>
</div>
@endsection
