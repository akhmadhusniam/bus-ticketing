@extends('layouts.app')

@section('title', 'Lupa kata sandi')

@section('content')
<section class="container page">
    <div class="card lookup-card">
        <h1>Lupa kata sandi</h1>
        <p class="muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

        @include('auth.errors')

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <label class="field">
                Email
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            </label>
            <button class="btn" type="submit">Kirim tautan</button>
        </form>

        <p class="muted small"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </div>
</section>
@endsection
