@extends('layouts.app', ['title' => 'Daftar · GROOMIFY'])

@section('content')
    <div class="auth-register-page-new">
        <!-- Decorative SVG backgrounds (Subtle Dark Bronze color matching mockup) -->
        <div class="decor-icon decor-top-right">
            <svg width="150" height="150" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="60" cy="60" r="1.5" fill="#201b10"/>
                <path d="M60 5V35M60 85V115M5 60H35M85 60H115M21.1 21.1L42.3 42.3M77.7 77.7L98.9 98.9M98.9 21.1L77.7 42.3M42.3 77.7L21.1 98.9" stroke="#201b10" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="decor-icon decor-bottom-left">
            <svg width="150" height="150" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Outlined Barber Scissors -->
                <circle cx="38" cy="82" r="10" stroke="#201b10" stroke-width="1.5"/>
                <circle cx="82" cy="82" r="10" stroke="#201b10" stroke-width="1.5"/>
                <path d="M44 74L74 25M76 74L46 25" stroke="#201b10" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </div>

        <header class="register-header">
            <a href="{{ route('home') }}" class="register-brand-title">Groomify</a>
            <p class="register-brand-subtitle">Barbershop Monochrome</p>
        </header>

        <section class="register-form-panel-new">
            <div class="register-copy-new">
                <h2>Gabung Groomify</h2>
                <p>Lengkapi data diri untuk memulai transformasi gaya Anda</p>
            </div>

            <form class="register-form-grid" method="POST" action="{{ route('register.store') }}">
                @csrf
                
                <div>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama Lengkap" required>
                    @error('name')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Alamat Email" required>
                    @error('email')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Nomor Telepon" required>
                    @error('phone')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <input type="password" name="password" placeholder="Password" required>
                    @error('password')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>
                
                <div>
                    <input type="password" name="password_confirmation" placeholder="Konfirmasi Password" required>
                </div>

                <button class="btn btn-gold" type="submit">Buat Akun &nbsp; →</button>

                <p class="register-footer-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk Sekarang</a></p>
            </form>
        </section>
    </div>
@endsection
