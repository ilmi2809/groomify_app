<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Groomify' }}</title>
    <meta name="description" content="Reservasi online barbershop premium Groomify.">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#8b701b">
    <link rel="apple-touch-icon" href="/images/icon-192.png">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
</head>
<body>
    @php
        $navLinks = [
            ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home')],
            ['label' => 'Reservasi', 'href' => route('booking.services'), 'active' => request()->routeIs('booking.*', 'reservations.current')],
            ['label' => 'Riwayat', 'href' => route('history.index'), 'active' => request()->routeIs('history.index', 'reservations.show', 'reservations.review.*')],
        ];
    @endphp
    <div class="site-shell">
        @unless (request()->routeIs('login', 'register', 'password.*'))
        <header class="topbar"><div class="container topbar-inner">
            <a class="brandmark" href="{{ route('home') }}">Groomify</a>
            <nav class="desktop-nav">@foreach ($navLinks as $link)<a href="{{ $link['href'] }}" @class(['nav-link', 'is-active' => $link['active']])>{{ $link['label'] }}</a>@endforeach</nav>
            <div class="nav-actions">@auth
                <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Apakah Anda yakin ingin keluar?')">@csrf<button class="btn btn-gold btn-nav btn-header-nav" type="submit">Keluar</button></form>
            @else
                <a class="btn btn-gold btn-nav btn-header-nav" href="{{ route('login') }}">Masuk</a><a class="btn btn-gold btn-nav btn-header-nav" href="{{ route('register') }}">Registrasi</a>
            @endauth</div>
        </div></header>
        @endunless
        <main class="page-body">
            @if (session('error') || session('status'))
                @php
                    $isError = session()->has('error') || \Illuminate\Support\Str::contains(session('status'), ['dipesan', 'penuh', 'batal', 'gagal', 'lewat', 'tidak dapat', 'salah', 'terjadi']);
                    $isInfo = !session()->has('error') && \Illuminate\Support\Str::contains(session('status'), ['diproses', 'kembali', 'konfirmasi', 'tunggu']);
                    $modalMessage = session('error') ?? session('status');
                    $modalTitle = session()->has('error') ? 'Perhatian' : ($isError ? 'Pemberitahuan' : ($isInfo ? 'Informasi Pembayaran' : 'Berhasil!'));
                @endphp
                <div class="success-modal-overlay" id="globalSuccessModal">
                    <div class="success-modal-card">
                        <div class="success-modal-icon" style="{{ $isError ? 'background: rgba(239, 68, 68, 0.15); color: #ef4444; border-color: rgba(239, 68, 68, 0.3);' : ($isInfo ? 'background: rgba(212, 175, 55, 0.15); color: var(--gold); border-color: rgba(212, 175, 55, 0.3);' : '') }}">
                            @if ($isError)
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            @elseif ($isInfo)
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            @else
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-5"/></svg>
                            @endif
                        </div>
                        <h2 class="success-modal-title" style="{{ $isError ? 'color: #ef4444;' : ($isInfo ? 'color: var(--gold);' : '') }}">{{ $modalTitle }}</h2>
                        <p class="success-modal-desc">{{ $modalMessage }}</p>
                        <button class="success-modal-btn" id="globalModalClose">Tutup</button>
                    </div>
                </div>
                <script>
                    (() => {
                        const overlay = document.getElementById('globalSuccessModal');
                        const closeBtn = document.getElementById('globalModalClose');
                        if (!overlay) return;

                        const dismiss = () => {
                            overlay.classList.add('is-leaving');
                            setTimeout(() => overlay.remove(), 350);
                        };

                        const timer = setTimeout(dismiss, 4000);

                        overlay.addEventListener('click', () => { clearTimeout(timer); dismiss(); });
                        closeBtn?.addEventListener('click', (e) => { e.stopPropagation(); clearTimeout(timer); dismiss(); });
                    })();
                </script>
            @endif
            @yield('content')
        </main>
        @unless (request()->routeIs('login', 'register', 'password.*'))
        <footer class="site-footer"><div class="container footer-grid">
            <div class="footer-brand-block"><div class="footer-brand">Groomify</div><p class="footer-copy">© 2026 Groomify Barbershop. All rights reserved.</p></div>
            <div class="footer-links"><a href="https://api.whatsapp.com/send?phone=6281803974879&text=Halo,%20Groomify%20Barbershop!%20Saya%20mau%20tanya-tanya/order" target="_blank">Kontak</a><a href="https://www.instagram.com/groomify.id?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" target="_blank">Instagram</a><a href="https://maps.app.goo.gl/e95ykydWUzTsCQcH8" target="_blank">Lokasi</a></div>
        </div></footer>
        @endunless
    </div>
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => console.log('Service Worker registered', reg))
                .catch(err => console.log('Service Worker registration failed', err));
        });
    }
    </script>
</body>
</html>
