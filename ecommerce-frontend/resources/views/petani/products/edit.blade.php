@extends('petani._layout')

@php $active = 'toko'; @endphp

@section('title', 'MAMI - Edit Produk')
@section('page_label', 'Edit Produk Petani Page')

@section('profile_content')
<div class="text-sm font-extrabold flex items-center gap-2">🛠️ Edit Produk</div>

@if (session('status'))
  <div class="mt-3 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
@endif

@error('product')
  <div class="mt-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">{{ $message }}</div>
@enderror

<form method="POST"
      action="{{ route('petani.product.update', $product['id']) }}"
      enctype="multipart/form-data"
      class="mt-4">
  @csrf
  @method('PUT')

  {{-- ====== EDIT PRODUK (2 kolom) ====== --}}
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    {{-- kiri --}}
    <div class="lg:col-span-6 space-y-4">
      <div class="bg-white rounded-2xl border border-black/10 p-5">
        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Nama produk</div>
          <input name="nama"
                 value="{{ old('nama', $product['nama'] ?? '') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]">
        </div>

        <div class="mt-4 grid grid-cols-12 items-start gap-3">
          <div class="col-span-4 text-[12px] font-bold pt-2">Deskripsi</div>
          <textarea name="deskripsi" rows="6"
                    class="col-span-8 rounded-2xl bg-white border border-black/20 px-4 py-3 outline-none text-[12px]">{{ old('deskripsi', $product['deskripsi'] ?? '') }}</textarea>
        </div>
      </div>
    </div>

    {{-- kanan --}}
    <div class="lg:col-span-6 space-y-4">
      <div class="bg-white rounded-2xl border border-black/10 p-5 space-y-4">
        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Kategori</div>
          <input name="kategori"
                 value="{{ old('kategori', $product['kategori'] ?? '') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]">
        </div>

        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Harga</div>
          <input name="harga"
                 value="{{ old('harga', $product['harga'] ?? '') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]">
        </div>

        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Stok</div>
          <input name="stok"
                 value="{{ old('stok', $product['stok'] ?? '') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]">
        </div>

        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Foto Produk</div>
          <div class="col-span-8 flex flex-wrap items-center gap-2">
            <input type="file" name="foto_produk" class="text-[12px]">

            @if(!empty($product['foto_product']))
              <span class="text-[11px] text-black/70 bg-white/50 border border-black/10 rounded-full px-3 py-1">
                {{ $product['foto_product'] }}
              </span>
            @endif
          </div>
        </div>
      </div>
    </div>

  </div>

  {{-- ====== CEK KUALITAS (full width bawah) ====== --}}
  <div class="mt-8">
    <div class="text-sm font-extrabold flex items-center gap-2">✅ Cek Kualitas</div>

    @error('quality')
      <div class="mt-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">{{ $message }}</div>
    @enderror

    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">

      {{-- WARNA --}}
      <div class="bg-white rounded-2xl border border-black/10 p-4">
        <div class="font-extrabold text-sm mb-2">Warna</div>
        @php
          $warnaOptions = ["pekat","cukup pekat","agak pudar","sedikit pucat","pucat","sangat pucat"];
          $selectedWarna = old('warna', $quality['warna'] ?? null);
        @endphp
        <div class="space-y-1">
          @foreach($warnaOptions as $opt)
            <label class="flex items-center gap-2 text-[12px]">
              <input type="radio" name="warna" value="{{ $opt }}" {{ $selectedWarna === $opt ? 'checked' : '' }}>
              <span>{{ ucwords($opt) }}</span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- TEKSTUR --}}
      <div class="bg-white rounded-2xl border border-black/10 p-4">
        <div class="font-extrabold text-sm mb-2">Tekstur</div>
        @php
          $teksturOptions = ["padat","cukup padat","kurang padat","agak lembek","lembek","hancur"];
          $selectedTekstur = old('tekstur', $quality['tekstur'] ?? null);
        @endphp
        <div class="space-y-1">
          @foreach($teksturOptions as $opt)
            <label class="flex items-center gap-2 text-[12px]">
              <input type="radio" name="tekstur" value="{{ $opt }}" {{ $selectedTekstur === $opt ? 'checked' : '' }}>
              <span>{{ ucwords($opt) }}</span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- AROMA --}}
      <div class="bg-white rounded-2xl border border-black/10 p-4">
        <div class="font-extrabold text-sm mb-2">Aroma</div>
        @php
          $aromaOptions = ["segar","cukup segar","aroma kurang","sedikit bau asing","bau menyengat","bau busuk"];
          $selectedAroma = old('aroma', $quality['aroma'] ?? null);
        @endphp
        <div class="space-y-1">
          @foreach($aromaOptions as $opt)
            <label class="flex items-center gap-2 text-[12px]">
              <input type="radio" name="aroma" value="{{ $opt }}" {{ $selectedAroma === $opt ? 'checked' : '' }}>
              <span>{{ ucwords($opt) }}</span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- UKURAN --}}
      <div class="bg-white rounded-2xl border border-black/10 p-4">
        <div class="font-extrabold text-sm mb-2">Ukuran</div>
        @php
          $ukuranOptions = ["besar","cukup besar","ukuran normal","campuran besar kecil","dominan kecil","kecil"];
          $selectedUkuran = old('ukuran', $quality['ukuran'] ?? null);
        @endphp
        <div class="space-y-1">
          @foreach($ukuranOptions as $opt)
            <label class="flex items-center gap-2 text-[12px]">
              <input type="radio" name="ukuran" value="{{ $opt }}" {{ $selectedUkuran === $opt ? 'checked' : '' }}>
              <span>{{ ucwords($opt) }}</span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- KERUSAKAN --}}
      <div class="bg-white rounded-2xl border border-black/10 p-4">
        <div class="font-extrabold text-sm mb-2">Tingkat Kerusakan</div>
        @php
          $kerusakanOptions = ["utuh","sedikit tersayat","ada tersayat ringan","banyak tersayat","tersayat setengah","busuk"];
          $selectedKerusakan = old('kerusakan', $quality['kerusakan'] ?? null);
        @endphp
        <div class="space-y-1">
          @foreach($kerusakanOptions as $opt)
            <label class="flex items-center gap-2 text-[12px]">
              <input type="radio" name="kerusakan" value="{{ $opt }}" {{ $selectedKerusakan === $opt ? 'checked' : '' }}>
              <span>{{ ucwords($opt) }}</span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- UMUR SIMPAN --}}
      <div class="bg-white rounded-2xl border border-black/10 p-4">
        <div class="font-extrabold text-sm mb-2">Umur Simpan</div>
        @php
          $umurOptions = ["kering tahan lama","cukup kering","kering standar","agak lembab","lembab","basah"];
          $selectedUmur = old('umur_simpan', $quality['umur_simpan'] ?? null);
        @endphp
        <div class="space-y-1">
          @foreach($umurOptions as $opt)
            <label class="flex items-center gap-2 text-[12px]">
              <input type="radio" name="umur_simpan" value="{{ $opt }}" {{ $selectedUmur === $opt ? 'checked' : '' }}>
              <span>{{ ucwords($opt) }}</span>
            </label>
          @endforeach
        </div>
      </div>

    </div>

    {{-- tombol bawah kualitas (optional): kalau mau tetap cuma tombol di atas, hapus block ini --}}
    <div class="mt-5 flex justify-end gap-2">
      <a href="{{ route('petani.store') }}"
         class="h-10 px-6 rounded-md bg-white border border-black/20 text-[12px] font-bold grid place-items-center">
        Kembali
      </a>
      <button class="h-10 px-7 rounded-md bg-red-600 hover:bg-red-700 text-white text-[12px] font-extrabold">
        Simpan
      </button>
    </div>
  </div>
</form>

@endsection
