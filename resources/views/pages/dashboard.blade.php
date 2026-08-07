@extends('layouts.app', ['title' => 'Akun Saya · GROOMIFY'])

@section('content')
    <div class="container page-stack history-page">
        <section class="history-banner">
            <div>
                <strong>Siap tampil rapi lagi?</strong>
                <p>Atur reservasi berikutnya lebih cepat dan cek semua jadwal Anda di satu tempat.</p>
            </div>
            <a class="btn btn-gold" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
        </section>

        <section class="page-intro">
            <span class="eyebrow">Akun Saya</span>
            <h1>Halo, {{ $dashboard['user'] }}</h1>
            <p>Lihat jadwal kunjungan, reservasi baru, dan riwayat Anda dengan lebih nyaman.</p>
        </section>

        <section class="stats-strip">
            <article class="stat-soft-card">
                <span>Total Kunjungan</span>
                <strong>{{ $dashboard['stats']['total_visits'] }}</strong>
            </article>
            <article class="stat-soft-card">
                <span>Poin Loyalitas</span>
                <strong>{{ number_format($dashboard['stats']['points']) }}</strong>
            </article>
            <article class="stat-soft-card stat-soft-card-wide">
                <span>Status Member</span>
                <strong>{{ $dashboard['stats']['member_status'] }}</strong>
            </article>
        </section>

        <a class="highlight-card" href="{{ route('booking.services') }}">
            <div class="highlight-icon">+</div>
            <div>
                <strong>Buat Reservasi Baru</strong>
                <p>Pilih layanan, capster, lalu tentukan jadwal hanya dalam beberapa langkah.</p>
            </div>
        </a>

        <section class="shortcut-grid">
            <a class="shortcut-card" href="{{ route('booking.services') }}">Layanan</a>
            <a class="shortcut-card" href="{{ route('booking.capsters') }}">Capster</a>
            <a class="shortcut-card" href="{{ route('history.index') }}">Riwayat</a>
            <a class="shortcut-card" href="{{ route('profile.show') }}">Profil</a>
            <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin keluar?')">
                @csrf
                <button class="shortcut-card" type="submit">Keluar</button>
            </form>
        </section>

        <section class="dashboard-grid">
            <article class="panel">
                <div class="panel-heading">
                    <h2>Riwayat Terakhir</h2>
                    <a href="{{ route('history.index') }}">Lihat Semua</a>
                </div>
                <div class="list-stack">
                    @foreach ($dashboard['recent_activity'] as $item)
                        <div class="list-row">
                            <div class="table-capster-avatar capster-avatar--{{ $item->capster->slug }}"></div>
                            <div>
                                <strong>{{ $item->service->name }}</strong>
                                <p>{{ $item->reserved_at->translatedFormat('d M Y') }} · {{ $item->capster->name }}</p>
                            </div>
                            <strong>Rp {{ number_format($item->total, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="panel panel-outline">
                <div class="panel-tag">Kunjungan Berikutnya</div>
                @if ($dashboard['next_visit'])
                    <div class="visit-meta">
                        <span>Tanggal & Waktu</span>
                        <strong>{{ $dashboard['next_visit']->reserved_at->translatedFormat('d M Y') }}</strong>
                        <p>{{ $dashboard['next_visit']->reserved_at->format('H:i') }} - {{ $dashboard['next_visit']->ends_at->format('H:i') }} WIB</p>
                    </div>
                    <div class="visit-meta">
                        <span>Layanan</span>
                        <strong>{{ $dashboard['next_visit']->service->name }}</strong>
                        <p>Bersama {{ $dashboard['next_visit']->capster->name }}</p>
                    </div>
                    <div class="stack-actions">
                        <a class="btn btn-dark" href="{{ route('reservations.current') }}">Lihat Detail</a>
                        <a class="btn btn-outline" href="{{ route('booking.schedule') }}">Atur Ulang</a>
                    </div>
                @else
                    <p class="empty-copy">Belum ada jadwal berikutnya.</p>
                @endif
            </article>
        </section>
    </div>
@endsection
