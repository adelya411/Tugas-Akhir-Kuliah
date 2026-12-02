@extends('layouts.auth')
@section('title','Admin Login')

@section('content')
<div class="mx-auto max-w-md mt-10 p-6 rounded-lg bg-white/50 border border-black/10">
  <h1 class="text-lg font-extrabold mb-4">Login Admin</h1>

  @if($errors->any())
    <div class="mb-3 text-red-600 text-sm font-bold">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('admin.login.perform') }}">
    @csrf
    <div class="mb-3">
      <label class="text-sm font-bold">Username</label>
      <input name="username" class="w-full h-10 rounded-md border px-3" required>
    </div>

    <div class="mb-4">
      <label class="text-sm font-bold">Password</label>
      <input type="password" name="password" class="w-full h-10 rounded-md border px-3" required>
    </div>

    <button class="w-full h-10 rounded-md bg-red-600 text-white font-extrabold">
      Login Admin
    </button>
  </form>
</div>
@endsection
