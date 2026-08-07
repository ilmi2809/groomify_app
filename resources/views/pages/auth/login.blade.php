@extends('layouts.app', ['title' => 'Masuk · GROOMIFY'])

@section('content')
    <div class="container auth-layout-page auth-login-page">
        <section class="auth-split-card">
            <div class="auth-visual-panel auth-visual-barber">
                <div class="auth-visual-copy">
                    <a href="{{ route('home') }}" class="auth-brand">Groomify</a>
                    <div><strong>Seni Merapikan<br><span>Diri Anda.</span></strong><p>Bergabunglah dengan komunitas pria yang menghargai presisi dan kualitas layanan grooming kelas dunia.</p></div>
                </div>
            </div>
            <div class="auth-form-panel">
                <h1>Masuk Akun</h1>
                <p>Selamat datang kembali. Masukkan detail akun Anda.</p>
                <form class="form-grid" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <label>
                        <span>Email</span>
                        <input type="text" name="login" value="{{ old('login') }}" placeholder="nama@email.com">
                        @error('login')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <label>
                        <div class="label-row">
                            <span>Kata Sandi</span>
                            <a href="{{ route('password.request') }}">Lupa sandi?</a>
                        </div>
                        <input type="password" name="password" placeholder="••••••••">
                        @error('password')
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <button class="btn btn-gold" type="submit">Masuk Sekarang</button>
                </form>
                <p class="auth-alt center-text">Belum punya akun? <a href="{{ route('register') }}">Daftar Sekarang</a></p>
            </div>
        </section>
    </div>
@endsection
