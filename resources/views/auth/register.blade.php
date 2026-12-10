@extends('layouts.app')

@section('title', 'Daftar Akun')
@section('meta_description', 'Buat akun untuk menyimpan riwayat pemesanan tiket bus.')

@section('content')
<section class="container page">
    <div class="card lookup-card">
        <h1>Daftar Akun</h1>
        <p class="muted">Tiket yang dipesan saat masuk akan tersimpan di halaman Tiket Saya.</p>

        @include('auth.errors')

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <label class="field">
                Nama lengkap
                <input type="text" name="name" value="{{ old('name') }}" maxlength="120" required autocomplete="name" autofocus>
            </label>
            <label class="field">
                Email
                <input type="email" name="email" value="{{ old('email') }}" maxlength="150" required autocomplete="email">
            </label>
            <label class="field">
                Nomor telepon <span class="small">(opsional)</span>
                <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel">
            </label>
            <label class="field">
                Kata sandi
                <input type="password" name="password" minlength="8" required autocomplete="new-password">
            </label>
            <label class="field">
                Ulangi kata sandi
                <input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
            </label>
            <button class="btn" type="submit">Daftar</button>
        </form>

        <p class="muted small">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</section>
@endsection
