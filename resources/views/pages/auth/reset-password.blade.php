@extends('layouts.app', ['title' => 'Reset Password · Groomify'])

@section('content')
<div class="auth-layout-page auth-register-page">
    <section class="auth-form-panel register-form-panel forgot-card">
        <a href="{{ route('home') }}" class="register-brand">Groomify</a>
        <div class="register-copy">
            <h1>Buat Password Baru</h1>
            <p>Masukkan password baru untuk akun Groomify Anda.</p>
        </div>
        <form class="form-grid" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>
                <span>Alamat Email</span>
                <input type="email" name="email" value="{{ old('email', $email) }}" placeholder="nama@email.com" required>
                @error('email')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label>
                <span>Password Baru</span>
                <input type="password" name="password" placeholder="••••••••" required>
                @error('password')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label>
                <span>Konfirmasi Password Baru</span>
                <input type="password" name="password_confirmation" placeholder="••••••••" required>
            </label>
            <button class="btn btn-gold" type="submit">Simpan Password Baru →</button>
        </form>
        <p class="auth-alt center-text"><a href="{{ route('login') }}">← Batal & Kembali ke Login</a></p>
    </section>
</div>
@endsection
