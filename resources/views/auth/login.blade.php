@extends('layouts.app')

@section('title', 'Masuk')
@section('meta_description', 'Masuk ke akun untuk melihat riwayat tiket bus Anda.')

@section('content')
<section class="container page">
    <div class="card lookup-card">
        <h1>Masuk</h1>
        <p class="muted">Masuk untuk melihat semua tiket yang Anda pesan.</p>

        @include('auth.errors')

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label class="field">
                Email
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            </label>
            <label class="field">
                Kata sandi
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya
            </label>
            <button class="btn" type="submit">Masuk</button>
        </form>

        <p class="muted small"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
        <p class="muted small">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </div>
</section>
@endsection
