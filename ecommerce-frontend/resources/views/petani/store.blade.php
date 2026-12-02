@extends('petani._layout')

@php $active = 'toko'; @endphp

@section('title', 'MAMI - Toko Saya')
@section('page_label', 'Petani Store Page')

@section('profile_content')
@php
  $store = $store ?? null;
  $user  = $user ?? [];
  $products = $products ?? [];

  $hasStore = !is_null($store);

  // Data toko
  $namaToko = $store['nama_toko'] ?? 'Toko Saya';
  $jam      = $store['jam_operasional'] ?? 'Senin-Sabtu, 08.00-17.00';

  // Data dari USER (bukan store)
  $alamat = $user['alamat'] ?? 'Alamat belum diisi';
  $telp   = $user['no_telepon'] ?? 'Nomor belum diisi';
@endphp


{{-- Alert Status / Error --}}
@if (session('status'))
  <div class="mb-3 rounded-md bg-green-100 text-green-800 px-3 py-2 text-sm">
    {{ session('status') }}
  </div>
@endif

@error('store')
  <div class="mb-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">
    {{ $message }}
  </div>
@enderror

@error('product')
  <div class="mb-3 rounded-md bg-red-100 text-red-800 px-3 py-2 text-sm">
    {{ $message }}
  </div>
@enderror

<div class="flex items-start justify-between gap-3">
  <div>
    <div class="text-sm font-extrabold flex items-center gap-2">
      🏪 Toko Saya
    </div>

    <div class="mt-3 flex items-start gap-3">
      <div class="h-10 w-10 rounded-full bg-white border border-black/10 grid place-items-center">
        👤
      </div>

      <div class="leading-snug">
        <div class="text-xl font-extrabold">{{ $namaToko }}</div>

        <div class="mt-1 text-[12px] text-black/70 flex flex-col gap-1">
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
  </div>

  {{-- Badge Status --}}
  <span class="px-3 py-1 rounded-full text-[11px] font-extrabold border
    {{ $hasStore ? 'bg-green-100 text-green-700 border-green-200' : 'bg-white/70 text-black/70 border-black/10' }}">
    {{ $hasStore ? 'Aktif' : 'Default' }}
  </span>
</div>

{{-- Action Buttons --}}
<div class="mt-4 flex flex-wrap items-center gap-2">
  @if($hasStore)
    <a href="{{ route('petani.store.edit') }}"
       class="h-9 px-4 rounded-md bg-white border border-black/20 text-[12px] font-bold grid place-items-center hover:bg-white/80 transition">
      Edit Toko
    </a>

    <a href="{{ route('petani.product.create') }}"
       class="h-9 px-4 rounded-md bg-red-600 hover:bg-red-700 text-white text-[12px] font-bold grid place-items-center shadow-sm transition">
      + Tambah Produk
    </a>

    {{-- Tombol lihat toko: aktifkan jika route publik sudah ada --}}
    @if(Route::has('petani.products') && !empty($store['id']))
      <a href="{{ route('petani.product.store', $store['id']) }}"
         class="h-9 px-4 rounded-md bg-white border border-black/20 text-[12px] font-bold grid place-items-center hover:bg-white/80 transition">
        Lihat Toko
      </a>
    @else
      <button type="button"
              class="h-9 px-4 rounded-md bg-white/60 border border-black/10 text-[12px] font-bold text-black/50 cursor-not-allowed">
        Lihat Toko
      </button>
    @endif

  @else
    <a href="{{ route('petani.store.edit') }}"
       class="h-9 px-5 rounded-md bg-red-600 hover:bg-red-700 text-white text-[12px] font-extrabold grid place-items-center shadow-sm transition">
      Lengkapi Toko
    </a>

    <div class="text-[12px] text-black/60 self-center">
      Lengkapi data toko untuk mulai menjual produk.
    </div>
  @endif
</div>

{{-- Quick Cards --}}
<div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
  <a href="{{ route ('petani.orders') }}"
     class="bg-white rounded-lg border border-black/10 p-4 text-center shadow-sm hover:bg-white/90 transition">
    <div class="text-3xl mb-2">🧾</div>
    <div class="font-extrabold text-sm">Pesanan</div>
    <div class="text-[11px] text-black/60 mt-1">Ringkasan pesanan</div>
  </a>

  <a href="#"
     class="bg-white rounded-lg border border-black/10 p-4 text-center shadow-sm hover:bg-white/90 transition">
    <div class="text-3xl mb-2">💰</div>
    <div class="font-extrabold text-sm">Keuangan</div>
    <div class="text-[11px] text-black/60 mt-1">Laporan pemasukan</div>
  </a>

  <a href="#"
     class="bg-white rounded-lg border border-black/10 p-4 text-center shadow-sm hover:bg-white/90 transition">
    <div class="text-3xl mb-2">📈</div>
    <div class="font-extrabold text-sm">Performa</div>
    <div class="text-[11px] text-black/60 mt-1">Statistik toko</div>
  </a>
</div>

{{-- Daftar Produk Toko Saya --}}
<div class="mt-8 border-t border-black/10 pt-6">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h2 class="text-base font-black text-slate-800">Daftar Produk Toko Saya</h2>
      <p class="text-[11px] text-slate-500">Produk yang telah disetujui admin ("Layak Jual") tampil di katalog pelanggan.</p>
    </div>

    <a href="{{ route('petani.product.create') }}"
       class="h-8 px-4 rounded-md bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold grid place-items-center transition shadow-sm">
      + Tambah Produk
    </a>
  </div>

  @php
    $backendBase = rtrim(config('services.backend.base_url'), '/');
    $imgUrl = function ($p) use ($backendBase) {
      $raw = $p->foto_produk ?? null;
      if (!$raw) return null;
      if (preg_match('~^https?://~i', $raw)) return $raw;
      if (str_starts_with($raw, '/')) return $backendBase . $raw;
      return $backendBase . '/' . $raw;
    };
  @endphp

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($products as $p)
      @php
        $id         = $p->id;
        $nama       = $p->nama;
        $kat        = $p->kategori;
        $harga      = (int)$p->harga;
        $stok       = (int)$p->stok;
        $img        = $imgUrl($p);
        $kategoriCf = $p->kategori_cf ?? 'Perlu pengecekan lebih lanjut';
        $isLayak    = in_array($kategoriCf, ['Layak jual', 'Sangat layak dijual']);
      @endphp

      <div class="rounded-xl border border-black/10 bg-white/70 backdrop-blur-sm p-4 shadow-sm hover:shadow transition flex flex-col justify-between">
        <div>
          <div class="flex items-start gap-3">
            <div class="h-16 w-16 rounded-xl bg-white border border-black/10 grid place-items-center overflow-hidden flex-shrink-0">
              @if($img)
                <img src="{{ $img }}" class="h-full w-full object-cover" alt="{{ $nama }}" onerror="this.style.display='none'; this.parentElement.innerHTML='🧅';">
              @else
                <span class="text-2xl">🧅</span>
              @endif
            </div>

            <div class="flex-1 min-w-0">
              <div class="font-extrabold text-[13px] text-slate-800 line-clamp-1" title="{{ $nama }}">{{ $nama }}</div>
              <div class="text-[11px] text-slate-500">{{ $kat }}</div>
              <div class="text-[12px] font-black text-red-600 mt-1">
                Rp {{ number_format($harga, 0, ',', '.') }}
              </div>
            </div>
          </div>

          {{-- Status Tiket Verifikasi Produk --}}
          <div class="mt-3 pt-2.5 border-t border-black/5">
            @php
              $isVerified = !empty($p->verified_at);
              $action = $p->verified_action ?? null;
              $isApproved = ($action === 'approve') || ($isVerified && in_array($kategoriCf, ['Layak jual', 'Sangat layak dijual']));
              $isRejected = ($action === 'reject') || ($isVerified && !$isApproved);
            @endphp

            @if($isApproved)
              <div class="p-2.5 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-950">
                <div class="flex items-center justify-between">
                  <span class="font-black text-[10px] flex items-center gap-1 text-emerald-800 uppercase">🎫 Tiket: Disetujui</span>
                  <span class="text-[9px] px-1.5 py-0.5 bg-emerald-600 text-white rounded font-black">✓ Layak Jual</span>
                </div>
                <div class="text-[10px] text-emerald-700 mt-1 leading-tight">
                  Produk sudah disetujui admin dan aktif tampil di katalog pelanggan.
                </div>
                @if(!empty($p->verified_at))
                  <div class="text-[9px] text-emerald-600/80 mt-1 border-t border-emerald-200/60 pt-0.5">
                    🕒 Diverifikasi: {{ date('d/m/Y H:i', strtotime($p->verified_at)) }}
                  </div>
                @endif
              </div>

            @elseif($isRejected)
              <div class="p-2.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-950">
                <div class="flex items-center justify-between">
                  <span class="font-black text-[10px] flex items-center gap-1 text-rose-800 uppercase">🎫 Tiket: Ditolak Admin</span>
                  <span class="text-[9px] px-1.5 py-0.5 bg-rose-600 text-white rounded font-black">✕ Perlu Tindak Lanjut</span>
                </div>
                <div class="text-[10px] text-rose-700 mt-1 leading-tight">
                  Produk disembunyikan dari pelanggan. Silakan klik <strong>Ubah</strong> untuk merevisi atau <strong>Batalkan / Hapus</strong>.
                </div>
                @if(!empty($p->verified_at))
                  <div class="text-[9px] text-rose-600/80 mt-1 border-t border-rose-200/60 pt-0.5">
                    🕒 Diverifikasi: {{ date('d/m/Y H:i', strtotime($p->verified_at)) }}
                  </div>
                @endif
              </div>

            @else
              <div class="p-2.5 rounded-lg bg-amber-50 border border-dashed border-amber-300 text-amber-950">
                <div class="flex items-center justify-between">
                  <span class="font-black text-[10px] flex items-center gap-1 text-amber-800 uppercase">🎫 Tiket: Menunggu Verifikasi</span>
                  <span class="text-[9px] px-1.5 py-0.5 bg-amber-500 text-white rounded font-black animate-pulse">⏳ Belum Diklik</span>
                </div>
                <div class="text-[10px] text-amber-700 mt-1 leading-tight">
                  Produk sedang menunggu verifikasi admin sebelum tampil di katalog pelanggan.
                </div>
              </div>
            @endif
          </div>

          <div class="mt-2.5 text-[10px] text-slate-500 flex items-center justify-between">
            <div>📦 Stok: <strong class="text-slate-700">{{ $stok }}</strong></div>
            <div>⭐ Rating: <strong class="text-slate-700">{{ number_format((float)($p->avg_rating ?? 0), 1) }}</strong></div>
          </div>
        </div>

        {{-- Action Buttons (Ubah & Hapus/Batalkan) --}}
        <div class="mt-3 pt-2.5 border-t border-black/5 flex items-center justify-end gap-2">
          <a href="{{ route('petani.product.edit', $id) }}"
             class="h-7 px-3 rounded-md bg-white border border-black/20 text-[11px] font-bold text-slate-700 grid place-items-center hover:bg-slate-100 transition shadow-sm">
            ✏️ Ubah
          </a>

          <form method="POST" action="{{ route('petani.product.destroy', $id) }}"
                onsubmit="return confirm('Apakah Anda yakin ingin membatalkan/menghapus produk \'{{ addslashes($nama) }}\'?');"
                class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    class="h-7 px-2.5 rounded-md bg-red-50 border border-red-200 text-red-600 text-[11px] font-bold hover:bg-red-100 transition shadow-sm">
              🗑️ Batalkan / Hapus
            </button>
          </form>
        </div>
      </div>
    @empty
      <div class="col-span-full bg-white rounded-xl border border-black/10 p-8 text-center">
        <div class="text-3xl mb-2">🧅</div>
        <div class="font-bold text-sm text-slate-700">Belum ada produk di toko Anda</div>
        <div class="text-xs text-slate-400 mt-1">Silakan klik tombol "+ Tambah Produk" di atas untuk menambahkan produk baru.</div>
      </div>
    @endforelse
  </div>
</div>
@endsection
