@extends('layouts.guest')

@section('content')
<div class="mx-auto max-w-md md:max-w-4xl">

  <div class="flex items-center justify-between">
    <div class="flex items-center gap-2">
      <div class="h-10 w-10 rounded-full bg-red-600 text-white grid place-items-center font-extrabold">A</div>
      <div>
        <div class="text-[12px] font-extrabold">Admin Panel</div>
        <div class="text-[10px] text-black/60">
          {{ session('backend_user.username') ?? 'Admin' }}
        </div>
      </div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="h-9 px-4 rounded-md bg-white/70 border border-black/10 text-[11px] font-extrabold">
        Logout
      </button>
    </form>
  </div>

  <div class="mt-3 grid grid-cols-2 md:grid-cols-5 gap-2">
    <a href="{{ route('admin.dashboard') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[10px] font-extrabold">Dashboard</a>
    <a href="{{ route('admin.users') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[10px] font-extrabold">Users</a>
    <a href="{{ route('admin.payments') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[10px] font-extrabold">Payments</a>
    <a href="{{ route('admin.shipments') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[10px] font-extrabold">Shipments</a>
    <a href="{{ route('admin.ranking.petani') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[10px] font-extrabold">Ranking</a>
    <a href="{{ route('admin.ranking.cf') }}" class="h-10 rounded-md bg-white/70 border border-black/10 grid place-items-center text-[10px] font-extrabold">Products</a>
  </div>

  @if(session('status'))
    <div class="mt-3 p-3 rounded-md bg-green-50 border border-green-200 text-[11px] font-bold text-green-700">
      {{ session('status') }}
    </div>
  @endif

  <div class="mt-3">
    @yield('admin_content')
  </div>

</div>
@endsection
