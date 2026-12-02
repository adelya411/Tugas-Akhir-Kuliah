@extends('admin.layout')

@section('admin_content')
<div class="rounded-xl bg-white/70 backdrop-blur-sm border border-black/10 p-5 shadow-sm">

  {{-- Header & Penjelasan --}}
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
    <div>
      <h1 class="text-base font-black text-slate-800 flex items-center gap-2">
        <span>🎫</span> Verifikasi & Kelayakan Produk Petani (Nilai CF)
      </h1>
      <p class="text-[11px] text-slate-500 mt-0.5">
        Admin perlu memverifikasi setiap produk petani. Perbedaan warna di <strong>Kolom Tiket</strong> menandakan status verifikasi admin secara real-time.
      </p>
    </div>

    {{-- Filter Status dengan Badge Counter --}}
    <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-lg border border-black/5 text-[11px] flex-wrap">
      <a href="{{ route('admin.ranking.cf', ['status' => 'all']) }}"
         class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1 {{ ($statusFilter ?? 'all') === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
        <span>Semua</span>
        <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ ($statusFilter ?? 'all') === 'all' ? 'bg-slate-200 text-slate-800' : 'bg-slate-200 text-slate-600' }}">{{ $counts['all'] ?? 0 }}</span>
      </a>

      <a href="{{ route('admin.ranking.cf', ['status' => 'layak']) }}"
         class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1 {{ ($statusFilter ?? '') === 'layak' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
        <span>Layak Jual</span>
        <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ ($statusFilter ?? '') === 'layak' ? 'bg-emerald-700 text-emerald-100' : 'bg-slate-200 text-slate-600' }}">{{ $counts['layak'] ?? 0 }}</span>
      </a>

      <a href="{{ route('admin.ranking.cf', ['status' => 'perlu_cek']) }}"
         class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1 {{ ($statusFilter ?? '') === 'perlu_cek' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
        <span>Perlu Cek Lanjut</span>
        <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ ($statusFilter ?? '') === 'perlu_cek' ? 'bg-rose-700 text-rose-100' : 'bg-slate-200 text-slate-600' }}">{{ $counts['perlu_cek'] ?? 0 }}</span>
      </a>

      <a href="{{ route('admin.ranking.cf', ['status' => 'pending']) }}"
         class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1 {{ ($statusFilter ?? '') === 'pending' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
        <span class="h-2 w-2 rounded-full bg-amber-400"></span>
        <span>Belum Diklik</span>
        <span class="text-[10px] px-1.5 py-0.2 rounded-full {{ ($statusFilter ?? '') === 'pending' ? 'bg-amber-600 text-amber-100' : 'bg-slate-200 text-slate-600' }}">{{ $counts['pending'] ?? 0 }}</span>
      </a>
    </div>
  </div>

  {{-- Panduan Legenda Warna Kolom Tiket --}}
  <div class="mb-4 p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px]">
    <div class="font-extrabold text-slate-700 mb-1.5 flex items-center gap-1.5">
      <span>💡</span> Panduan Status Warna pada <strong>Kolom Tiket</strong>:
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
      <div class="flex items-start gap-2 p-2 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-950">
        <span class="text-base">🟢</span>
        <div>
          <strong class="text-emerald-800">Tiket Hijau (Disetujui Admin):</strong>
          <p class="text-[10px] text-emerald-700 mt-0.5">Sudah diverifikasi "Layak Jual". Produk otomatis tampil dan bisa dibeli oleh pelanggan di katalog.</p>
        </div>
      </div>

      <div class="flex items-start gap-2 p-2 rounded-lg bg-rose-50 border border-rose-300 text-rose-950">
        <span class="text-base">🔴</span>
        <div>
          <strong class="text-rose-800">Tiket Merah (Ditolak Admin):</strong>
          <p class="text-[10px] text-rose-700 mt-0.5">Sudah diverifikasi "Perlu Pengecekan Lebih Lanjut". Disembunyikan dari pelanggan, petani harus ubah atau batalkan produk.</p>
        </div>
      </div>

      <div class="flex items-start gap-2 p-2 rounded-lg bg-amber-50 border border-dashed border-amber-400 text-amber-950">
        <span class="text-base">🟡</span>
        <div>
          <strong class="text-amber-800">Tiket Kuning (Belum Diklik Admin):</strong>
          <p class="text-[10px] text-amber-700 mt-0.5">Produk baru atau baru diubah petani. Belum pernah diverifikasi admin dan menunggu klik keputusan.</p>
        </div>
      </div>
    </div>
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

  {{-- Header Tabel Deskripsi Kolom (Khusus Desktop) --}}
  <div class="hidden lg:grid grid-cols-12 gap-3 px-4 py-2 bg-slate-100 rounded-lg text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">
    <div class="col-span-5">No & Detail Produk Petani</div>
    <div class="col-span-2 text-center">Nilai CF (Pakar)</div>
    <div class="col-span-3 text-center">🎫 Kolom Tiket Status Verifikasi</div>
    <div class="col-span-2 text-center">Aksi Verifikasi Admin</div>
  </div>

  <div class="space-y-3">
    @forelse($products as $index => $p)
      @php
        $isVerified = !is_null($p->verified_at);
        $action = $p->verified_action ?? null;
        $isApproved = ($action === 'approve') || ($isVerified && in_array($p->kategori_cf, ['Layak jual', 'Sangat layak dijual']));
        $isRejected = ($action === 'reject') || ($isVerified && !$isApproved);
        $isPending = !$isVerified;
        $img = $imgUrl($p);
      @endphp

      <div class="flex flex-col lg:grid lg:grid-cols-12 gap-4 p-4 rounded-xl bg-white border {{ $isApproved ? 'border-emerald-300' : ($isRejected ? 'border-rose-300' : 'border-amber-300 bg-amber-50/20') }} shadow-sm hover:shadow-md transition items-center">

        {{-- Kolom 1: No & Info Produk (Col-span 5) --}}
        <div class="col-span-5 flex items-start gap-3 w-full">
          {{-- Ranking Badge --}}
          <div class="text-sm font-black text-slate-400 w-6 text-center pt-1 flex-shrink-0">
            #{{ $index + 1 }}
          </div>

          {{-- Foto Produk --}}
          <div class="h-16 w-16 rounded-xl overflow-hidden border border-black/10 bg-slate-50 grid place-items-center flex-shrink-0">
            @if($img)
              <img src="{{ $img }}"
                   class="h-full w-full object-cover"
                   onerror="this.style.display='none'; this.parentElement.innerHTML='🧅';">
            @else
              <span class="text-2xl">🧅</span>
            @endif
          </div>

          {{-- Detail Info --}}
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-black text-sm text-slate-800">
                {{ $p->nama }}
              </span>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200">
                {{ $p->kategori }}
              </span>
            </div>

            <div class="text-[11px] text-slate-500 mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5">
              <span>👤 Petani: <strong class="text-slate-700">{{ $p->seller_name ?? 'Petani #'.$p->user_id }}</strong></span>
              @if(!empty($p->nama_toko))
                <span>🏪 Toko: <strong class="text-slate-700">{{ $p->nama_toko }}</strong></span>
              @endif
            </div>

            <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-3">
              <span>📦 Stok: <strong class="text-slate-700">{{ $p->stok }}</strong></span>
              <span class="text-red-600 font-extrabold">Rp {{ number_format($p->harga, 0, ',', '.') }}</span>
            </div>
          </div>
        </div>

        {{-- Kolom 2: Nilai CF (Col-span 2) --}}
        <div class="col-span-2 w-full lg:w-auto text-left lg:text-center px-3 py-2 bg-slate-50 rounded-lg border border-slate-200 flex-shrink-0">
          <div class="text-[10px] uppercase font-bold text-slate-400">
            Nilai CF
          </div>
          <div class="text-lg font-black {{ $isApproved ? 'text-emerald-600' : ($isRejected ? 'text-rose-600' : 'text-amber-600') }}">
            {{ number_format((float)($p->cf ?? 0), 4) }}
          </div>
        </div>

        {{-- Kolom 3: 🎫 KOLOM TIKET STATUS VERIFIKASI (Col-span 3) --}}
        <div class="col-span-3 w-full">
          @if($isApproved)
            {{-- TIKET HIJAU: SUDAH DIKLIK & DISETUJUI ADMIN --}}
            <div class="p-3 rounded-xl bg-emerald-50/90 border-2 border-emerald-500 text-emerald-950 relative overflow-hidden shadow-xs">
              <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black tracking-wider text-emerald-800 flex items-center gap-1 uppercase">
                  <span>🎫</span> TIKET VERIFIKASI #{{ $p->id }}
                </span>
                <span class="px-2 py-0.5 rounded text-[9px] font-black bg-emerald-600 text-white shadow-xs">
                  ✓ SUDAH DIVERIFIKASI
                </span>
              </div>

              <div class="font-extrabold text-xs text-emerald-900 flex items-center gap-1.5 mt-1">
                <span class="h-2 w-2 rounded-full bg-emerald-600 animate-pulse"></span>
                <span>LAYAK JUAL (DISETUJUI)</span>
              </div>

              <div class="text-[10px] text-emerald-700 mt-0.5 leading-tight">
                Aktif di katalog pelanggan
              </div>

              @if(!empty($p->verified_at))
                <div class="text-[9px] text-emerald-600/80 mt-1 border-t border-emerald-200/80 pt-1 flex items-center gap-1">
                  <span>🕒</span> Diverifikasi: {{ date('d/m/Y H:i', strtotime($p->verified_at)) }}
                </div>
              @endif
            </div>

          @elseif($isRejected)
            {{-- TIKET MERAH: SUDAH DIKLIK & DITOLAK ADMIN --}}
            <div class="p-3 rounded-xl bg-rose-50/90 border-2 border-rose-500 text-rose-950 relative overflow-hidden shadow-xs">
              <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black tracking-wider text-rose-800 flex items-center gap-1 uppercase">
                  <span>🎫</span> TIKET VERIFIKASI #{{ $p->id }}
                </span>
                <span class="px-2 py-0.5 rounded text-[9px] font-black bg-rose-600 text-white shadow-xs">
                  ✕ SUDAH DIVERIFIKASI
                </span>
              </div>

              <div class="font-extrabold text-xs text-rose-900 flex items-center gap-1.5 mt-1">
                <span class="h-2 w-2 rounded-full bg-rose-600"></span>
                <span>PERLU TINDAK LANJUT (DITOLAK)</span>
              </div>

              <div class="text-[10px] text-rose-700 mt-0.5 leading-tight">
                Disembunyikan dari pelanggan (Petani harus edit/hapus)
              </div>

              @if(!empty($p->verified_at))
                <div class="text-[9px] text-rose-600/80 mt-1 border-t border-rose-200/80 pt-1 flex items-center gap-1">
                  <span>🕒</span> Diverifikasi: {{ date('d/m/Y H:i', strtotime($p->verified_at)) }}
                </div>
              @endif
            </div>

          @else
            {{-- TIKET KUNING / AMBER: BELUM DIVERIFIKASI / BELUM DIKLIK ADMIN --}}
            <div class="p-3 rounded-xl bg-amber-50/90 border-2 border-dashed border-amber-400 text-amber-950 relative overflow-hidden shadow-xs">
              <div class="flex items-center justify-between gap-1 mb-1">
                <span class="text-[10px] font-black tracking-wider text-amber-800 flex items-center gap-1 uppercase">
                  <span>🎫</span> TIKET VERIFIKASI #{{ $p->id }}
                </span>
                <span class="px-2 py-0.5 rounded text-[9px] font-black bg-amber-500 text-white animate-pulse shadow-xs">
                  ⏳ BELUM DIKLIK
                </span>
              </div>

              <div class="font-extrabold text-xs text-amber-900 flex items-center gap-1.5 mt-1">
                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                <span>MENUNGGU VERIFIKASI</span>
              </div>

              <div class="text-[10px] text-amber-700 mt-0.5 leading-tight">
                Produk baru diajukan • Menunggu verifikasi admin
              </div>

              <div class="text-[9px] text-amber-600/80 mt-1 border-t border-amber-200/80 pt-1 flex items-center gap-1">
                <span>⚠️</span> Belum pernah diklik admin
              </div>
            </div>
          @endif
        </div>

        {{-- Kolom 4: Aksi Verifikasi Admin (Col-span 2) --}}
        <div class="col-span-2 w-full flex flex-col gap-1.5 flex-shrink-0 border-t lg:border-t-0 pt-3 lg:pt-0">
          {{-- Tombol Setujui (Layak Jual) --}}
          <form method="POST" action="{{ route('admin.products.verify', $p->id) }}" class="w-full">
            @csrf
            <input type="hidden" name="status" value="Layak jual">
            <button type="submit"
                    class="w-full h-8 px-2 rounded-lg text-[11px] font-black transition flex items-center justify-center gap-1 shadow-xs {{ $isApproved ? 'bg-emerald-700 text-white ring-2 ring-emerald-500 ring-offset-1' : 'bg-white text-emerald-700 border border-emerald-300 hover:bg-emerald-50' }}"
                    title="Setujui produk agar tampil di katalog pelanggan">
              <span>✓</span> {{ $isApproved ? 'Sudah Disetujui' : 'Setujui (Layak)' }}
            </button>
          </form>

          {{-- Tombol Tolak (Perlu Cek Lanjut) --}}
          <form method="POST" action="{{ route('admin.products.verify', $p->id) }}" class="w-full">
            @csrf
            <input type="hidden" name="status" value="Perlu pengecekan lebih lanjut">
            <button type="submit"
                    class="w-full h-8 px-2 rounded-lg text-[11px] font-black transition flex items-center justify-center gap-1 shadow-xs {{ $isRejected ? 'bg-rose-700 text-white ring-2 ring-rose-500 ring-offset-1' : 'bg-white text-rose-700 border border-rose-300 hover:bg-rose-50' }}"
                    title="Tolak atau minta petani merevisi produk">
              <span>✕</span> {{ $isRejected ? 'Sudah Ditolak' : 'Tolak (Perlu Cek)' }}
            </button>
          </form>
        </div>

      </div>

    @empty
      <div class="text-center py-10 bg-white rounded-xl border border-black/10">
        <div class="text-3xl mb-2">🥬</div>
        <div class="text-sm font-bold text-slate-700">Tidak ada produk dalam status ini</div>
        <div class="text-xs text-slate-400 mt-1">Silakan pilih filter lain di bagian atas untuk melihat produk.</div>
      </div>
    @endforelse
  </div>

</div>
@endsection
