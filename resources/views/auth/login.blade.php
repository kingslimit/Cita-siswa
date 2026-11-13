@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<h1 class="h2">Masuk</h1>
@include('partials.flash')

<form action="{{ route('login') }}" method="POST" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input">
    </div>
    <div>
        <label for="password" class="label">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
    </div>
    <label class="flex items-center gap-2 text-sm text-muted">
        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line"> Ingat saya di perangkat ini
    </label>
    <button type="submit" class="btn btn-primary w-full">Masuk</button>
</form>

<p class="text-center text-sm text-muted">
    Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar</a>
</p>
<p class="text-center text-xs text-muted">Lupa password? Hubungi admin untuk mengatur ulang.</p>
@endsection
