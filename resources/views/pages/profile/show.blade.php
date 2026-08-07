@extends('layouts.app', ['title' => 'Profil · GROOMIFY'])

@section('content')
    <div class="container page-stack profile-page">
        <div class="profile-layout-grid">
            <aside class="profile-left-column">
                <section class="profile-card">
                    <div class="profile-photo-frame"></div>
                    <span class="eyebrow">Akun Anda</span>
                    <h1>{{ $profile['name'] }}</h1>
                    <p class="membership">{{ $profile['membership'] }}</p>
                    <div class="profile-contact-list">
                        <div class="profile-contact-item">
                            <span>Email</span>
                            <strong>{{ $profile['email'] }}</strong>
                        </div>
                        <div class="profile-contact-item">
                            <span>No. Handphone</span>
                            <strong>{{ $profile['phone'] }}</strong>
                        </div>
                    </div>
                </section>

                <section class="points-card profile-points-card">
                    <span class="points-label">Poin Loyalitas</span>
                    <div class="points-value">
                        <strong>{{ number_format($profile['points']) }}</strong>
                        <small>G-Points</small>
                    </div>
                    <p>Anda tinggal {{ number_format($profile['points_needed']) }} poin lagi untuk mendapatkan potongan Executive Grooming gratis.</p>
                    <button class="btn btn-gold" type="button">Tukarkan Poin</button>
                </section>
            </aside>

            <div class="profile-right-column">
                <section class="panel panel-light profile-settings-card">
                    <div class="profile-section-heading">
                        <div>
                            <span class="eyebrow">Pengaturan Akun</span>
                            <h2>Pengaturan Profil</h2>
                        </div>
                    </div>
                    <div class="form-grid two-columns">
                        <label>
                            <span>Nama Lengkap</span>
                            <input type="text" value="{{ $profile['name'] }}" readonly>
                        </label>
                        <label>
                            <span>Email</span>
                            <input type="text" value="{{ $profile['email'] }}" readonly>
                        </label>
                        <label>
                            <span>No. Handphone</span>
                            <input type="text" value="{{ $profile['phone'] }}" readonly>
                        </label>
                        <label>
                            <span>Username</span>
                            <input type="text" value="{{ $profile['username'] }}" readonly>
                        </label>
                    </div>
                    <div class="divider divider-spaced"></div>
                    <p class="profile-form-note">Ubah kata sandi kapan saja untuk menjaga keamanan akun Anda.</p>
                    <div class="form-grid two-columns">
                        <label>
                            <span>Kata Sandi Baru</span>
                            <input type="password" value="password" readonly>
                        </label>
                        <label>
                            <span>Konfirmasi Kata Sandi Baru</span>
                            <input type="password" value="password" readonly>
                        </label>
                    </div>
                    <div class="split-actions split-actions-footer align-right">
                        <button class="btn btn-outline" type="button">Batal</button>
                        <button class="btn btn-dark" type="button">Simpan Perubahan</button>
                    </div>
                </section>

                <section class="panel panel-light profile-history-card">
                    <div class="profile-section-heading">
                        <div>
                            <span class="eyebrow">Loyalitas</span>
                            <h2>Riwayat Poin</h2>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="history-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Aktivitas</th>
                                    <th>Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($profile['point_history'] as $item)
                                    <tr>
                                        <td>{{ $item['date'] }}</td>
                                        <td>{{ $item['activity'] }}</td>
                                        <td @class(['text-danger' => str_starts_with($item['points'], '-'), 'text-gold' => str_starts_with($item['points'], '+')])>{{ $item['points'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
