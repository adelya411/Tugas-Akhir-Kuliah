@extends('admin.layout')

@section('admin_content')
<div class="rounded-md bg-white/35 border border-black/10 p-4">
  <div class="text-[12px] font-extrabold">Ranking Petani</div>
  <div class="text-[10px] text-black/60 mt-1">Sumber: GET /admin/ranking/petani</div>

  <div class="mt-3 space-y-2">
    @forelse($rows as $r)
      @php
        $name = $r['nama'] ?? $r['username'] ?? $r['petani'] ?? '-';
        $score = $r['score'] ?? $r['nilai'] ?? $r['total'] ?? '-';
      @endphp
      <div class="p-3 rounded-md bg-white/70 border border-black/10 flex items-center justify-between">
        <div class="text-[11px] font-extrabold">{{ $name }}</div>
        <div class="text-[11px] font-extrabold text-red-700">{{ $score }}</div>
      </div>
    @empty
      <div class="text-[11px] text-black/60">Data ranking kosong.</div>
    @endforelse
  </div>
</div>
@endsection
