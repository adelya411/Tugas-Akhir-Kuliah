@extends('admin.layout')

@section('admin_content')
<div class="rounded-md bg-white/35 border border-black/10 p-4">
  <div class="text-[12px] font-extrabold">Users</div>
  <div class="text-[10px] text-black/60 mt-1">Sumber: GET /admin/users</div>

  <div class="mt-3 space-y-2">
    @forelse($users as $u)
      @php
        $id = $u['id'] ?? '-';
        $username = $u['username'] ?? '-';
        $role = $u['jenis_pengguna'] ?? $u['role'] ?? '-';
        $email = $u['email'] ?? '-';
      @endphp
      <div class="p-3 rounded-md bg-white/70 border border-black/10">
        <div class="flex items-center justify-between">
          <div>
            <div class="text-[11px] font-extrabold">{{ $username }} <span class="text-[10px] text-black/60">(ID: {{ $id }})</span></div>
            <div class="text-[10px] text-black/60">{{ $email }} • Role: <span class="font-bold">{{ $role }}</span></div>
          </div>
        </div>
      </div>
    @empty
      <div class="text-[11px] text-black/60">User kosong.</div>
    @endforelse
  </div>
</div>
@endsection
