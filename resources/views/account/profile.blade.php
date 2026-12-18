@extends('layouts.app')

@section('title', 'Profil')

@section('content')
@php($user = auth()->user())
<section class="container page">
    <h1>Profil</h1>
    <p class="muted"><a href="{{ route('account.bookings') }}">&larr; Tiket Saya</a></p>

    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('account.profile.update') }}" class="card lookup-card">
        @csrf
        @method('PUT')
        <h2>Data diri</h2>
        @if ($errors->any())
            <div class="alert" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <label class="field">
            Nama lengkap
            <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required autocomplete="name">
        </label>
        <label class="field">
            Email <span class="small">(dipakai untuk masuk, tidak bisa diubah)</span>
            <input type="email" value="{{ $user->email }}" disabled>
        </label>
        <label class="field">
            Nomor telepon <span class="small">(opsional)</span>
            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel">
        </label>
        <button class="btn" type="submit">Simpan profil</button>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="card lookup-card">
        @csrf
        @method('PUT')
        <h2>Ganti kata sandi</h2>
        @if ($errors->password->any())
            <div class="alert" role="alert"><ul>@foreach ($errors->password->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <label class="field">
            Kata sandi saat ini
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label class="field">
            Kata sandi baru
            <input type="password" name="password" minlength="8" required autocomplete="new-password">
        </label>
        <label class="field">
            Ulangi kata sandi baru
            <input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
        </label>
        <button class="btn" type="submit">Ganti kata sandi</button>
    </form>
</section>
@endsection
