@extends('petani._layout')

@php $active = 'toko'; @endphp

@section('title', 'MAMI - Tambah Produk')
@section('page_label', 'Add Produk Petani Page')

@section('profile_content')
<div class="text-sm font-extrabold flex items-center gap-2">➕ Tambah Produk</div>

@if (session('status'))
  <div class="mt-3 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">{{ session('status') }}</div>
@endif

@error('product')
  <div class="mt-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">{{ $message }}</div>
@enderror

@error('quality')
  <div class="mt-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">{{ $message }}</div>
@enderror

<form method="POST" action="{{ route('petani.product.store') }}" enctype="multipart/form-data" class="mt-4">
  @csrf

  {{-- ====== PRODUK (2 kolom) ====== --}}
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <div class="lg:col-span-6 space-y-4">
      <div class="bg-white rounded-2xl border border-black/10 p-5">
        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Nama produk</div>
          <input name="nama" value="{{ old('nama') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]">
        </div>

        <div class="mt-4 grid grid-cols-12 items-start gap-3">
          <div class="col-span-4 text-[12px] font-bold pt-2">Deskripsi</div>
          <textarea name="deskripsi" rows="6"
                    class="col-span-8 rounded-2xl bg-white border border-black/20 px-4 py-3 outline-none text-[12px]">{{ old('deskripsi') }}</textarea>
        </div>

        <div class="mt-4 grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Kategori</div>
          <input name="kategori" value="{{ old('kategori') }}"
                 placeholder="Contoh: Sayuran"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]">
        </div>
      </div>
    </div>

    <div class="lg:col-span-6 space-y-4">
      <div class="bg-white rounded-2xl border border-black/10 p-5 space-y-4">
        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Harga</div>
          <input name="harga" value="{{ old('harga') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]"
                 placeholder="15000">
        </div>

        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Stok</div>
          <input name="stok" value="{{ old('stok') }}"
                 class="col-span-8 h-10 rounded-full bg-white border border-black/20 px-4 outline-none text-[12px]"
                 placeholder="1200">
        </div>

        <div class="grid grid-cols-12 items-center gap-3">
          <div class="col-span-4 text-[12px] font-bold">Foto Produk</div>
          <input type="file" name="foto_produk" class="col-span-8 text-[12px]">
        </div>
      </div>
    </div>
  </div>

  {{-- ====== KUALITAS (full width) ====== --}}
  <div class="mt-8">
    <div class="text-sm font-extrabold flex items-center gap-2">✅ Cek Kualitas</div>

    @php
      $radio = "h-4 w-4";
      $label = "flex items-center gap-2 text-[12px] text-black/80";
      $groupTitle = "text-[12px] font-extrabold mb-2";
      $card = "bg-white/70 border border-black/10 rounded-2xl p-4";
    @endphp

    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div class="{{ $card }}">
        <div class="{{ $groupTitle }}">Warna</div>
        @foreach (['pekat','cukup pekat','agak pudar','sedikit pucat','pucat','sangat pucat'] as $v)
          <label class="{{ $label }}">
            <input class="{{ $radio }}" type="radio" name="warna" value="{{ $v }}" {{ old('warna')===$v ? 'checked' : '' }}>
            <span>{{ ucwords($v) }}</span>
          </label>
        @endforeach
      </div>

      <div class="{{ $card }}">
        <div class="{{ $groupTitle }}">Tekstur</div>
        @foreach (['padat','cukup padat','kurang padat','agak lembek','lembek','hancur'] as $v)
          <label class="{{ $label }}">
            <input class="{{ $radio }}" type="radio" name="tekstur" value="{{ $v }}" {{ old('tekstur')===$v ? 'checked' : '' }}>
            <span>{{ ucwords($v) }}</span>
          </label>
        @endforeach
      </div>

      <div class="{{ $card }}">
        <div class="{{ $groupTitle }}">Aroma</div>
        @foreach (['segar','cukup segar','aroma kurang','sedikit bau asing','bau menyengat','bau busuk'] as $v)
          <label class="{{ $label }}">
            <input class="{{ $radio }}" type="radio" name="aroma" value="{{ $v }}" {{ old('aroma')===$v ? 'checked' : '' }}>
            <span>{{ ucwords($v) }}</span>
          </label>
        @endforeach
      </div>

      <div class="{{ $card }}">
        <div class="{{ $groupTitle }}">Ukuran</div>
        @foreach (['besar','cukup besar','ukuran normal','campuran besar kecil','dominan kecil','kecil'] as $v)
          <label class="{{ $label }}">
            <input class="{{ $radio }}" type="radio" name="ukuran" value="{{ $v }}" {{ old('ukuran')===$v ? 'checked' : '' }}>
            <span>{{ ucwords($v) }}</span>
          </label>
        @endforeach
      </div>

      <div class="{{ $card }}">
        <div class="{{ $groupTitle }}">Tingkat Kerusakan</div>
        @foreach (['utuh','sedikit tersayat','ada tersayat ringan','banyak tersayat','tersayat setengah','busuk'] as $v)
          <label class="{{ $label }}">
            <input class="{{ $radio }}" type="radio" name="kerusakan" value="{{ $v }}" {{ old('kerusakan')===$v ? 'checked' : '' }}>
            <span>{{ ucwords($v) }}</span>
          </label>
        @endforeach
      </div>

      <div class="{{ $card }}">
        <div class="{{ $groupTitle }}">Umur Simpan</div>
        @foreach (['kering tahan lama','cukup kering','kering standar','agak lembab','lembab','basah'] as $v)
          <label class="{{ $label }}">
            <input class="{{ $radio }}" type="radio" name="umur_simpan" value="{{ $v }}" {{ old('umur_simpan')===$v ? 'checked' : '' }}>
            <span>{{ ucwords($v) }}</span>
          </label>
        @endforeach
      </div>
    </div>

    <div class="pt-6 flex justify-end gap-2">
      <a href="{{ route('petani.store') }}"
         class="h-10 px-6 rounded-md bg-white border border-black/20 text-[12px] font-bold grid place-items-center">
        Batal
      </a>

      <button class="h-10 px-7 rounded-md bg-red-600 hover:bg-red-700 text-white text-[12px] font-extrabold">
        Simpan
      </button>
    </div>
  </div>

</form>
@endsection
