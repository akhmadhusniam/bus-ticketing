@extends('layouts.app')

@section('title', 'Atur ulang kata sandi')

@section('content')
<section class="container page">
    <div class="card lookup-card">
        <h1>Atur ulang kata sandi</h1>

        @include('auth.errors')

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="field">
                Email
                <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
            </label>
            <label class="field">
                Kata sandi baru
                <input type="password" name="password" required autocomplete="new-password" minlength="8">
            </label>
            <label class="field">
                Ulangi kata sandi baru
                <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8">
            </label>
            <button class="btn" type="submit">Simpan kata sandi</button>
        </form>
    </div>
</section>
@endsection
