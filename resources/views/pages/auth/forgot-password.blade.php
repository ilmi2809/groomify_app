@extends('layouts.app', ['title' => 'Lupa Password · Groomify'])

@section('content')
<div class="auth-layout-page auth-register-page"><section class="auth-form-panel register-form-panel forgot-card">
    <a href="{{ route('home') }}" class="register-brand">Groomify</a>
    <div class="register-copy"><h1>Lupa Password?</h1><p>Masukkan email Anda untuk menerima instruksi reset kata sandi.</p></div>
    <form class="form-grid" method="POST" action="{{ route('password.email') }}">@csrf
        <label><span>Alamat Email</span><input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
        <button class="btn btn-gold" type="submit">Kirim Link Reset →</button>
    </form>
    <p class="auth-alt center-text"><a href="{{ route('login') }}">← Kembali ke Login</a></p>
</section></div>

@if (session('status'))
<div class="success-modal-overlay" id="successModal">
    <div class="success-modal-card">
        <div class="success-modal-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-5"/></svg>
        </div>
        <h2 class="success-modal-title">Email Terkirim!</h2>
        <p class="success-modal-desc">{{ session('status') }}</p>
        <button class="success-modal-btn" id="successModalClose">Tutup</button>
    </div>
</div>
<script>
(() => {
    const overlay = document.getElementById('successModal');
    const closeBtn = document.getElementById('successModalClose');
    const loginUrl = @json(route('login'));
    if (!overlay) return;

    // Suppress the layout global modal since this page has its own with redirect
    const globalModal = document.getElementById('globalSuccessModal');
    if (globalModal) globalModal.remove();

    const dismiss = () => {
        overlay.classList.add('is-leaving');
        setTimeout(() => { window.location.href = loginUrl; }, 350);
    };

    // Auto dismiss after 3 seconds
    const timer = setTimeout(dismiss, 3000);

    // Click anywhere on overlay to dismiss
    overlay.addEventListener('click', () => { clearTimeout(timer); dismiss(); });

    // Click Tutup button
    closeBtn.addEventListener('click', (e) => { e.stopPropagation(); clearTimeout(timer); dismiss(); });
})();
</script>
@endif
@endsection
