@extends('layouts.app', ['title' => 'Detail Reservasi · Groomify'])

@section('content')
<div class="container page-stack reservation-detail-page-new">
    <div class="reservation-header-row">
        <div class="reservation-title-group">
            <a class="back-link-new" href="{{ route('history.index') }}" style="font-size: 0.75rem; font-weight: 700; color: #8c8577; letter-spacing: 0.05em; text-decoration: none;">← KEMBALI KE RIWAYAT</a>
            <h1 class="reservation-id-title">#GRM-{{ str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT) }}-{{ $reservation->reserved_at->format('Y') }}</h1>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <div class="reservation-status-badge {{ $reservation->payment_status === 'Lunas' ? 'is-paid' : ($reservation->status === 'Dibatalkan' ? 'is-cancelled' : 'is-unpaid') }}">
                @if($reservation->status === 'Dibatalkan')
                    <span class="badge-icon">✕</span> DIBATALKAN
                @elseif($reservation->payment_status === 'Lunas')
                    @if($reservation->status === 'Selesai')
                        <span class="badge-icon">✓</span> SELESAI
                    @else
                        <span class="badge-icon">✓</span> LUNAS
                    @endif
                @else
                    <span class="badge-icon">💵</span> MENUNGGU PEMBAYARAN
                @endif
            </div>
        </div>
    </div>

    <div class="reservation-grid-layout">
        <!-- Kolom Kiri -->
        <div class="reservation-main-column">
            <!-- Combined Detail Layanan Card -->
            <div class="detail-card-panel">
                <!-- Title on the left, Scissor Icon on the right -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 6px;">KATEGORI LAYANAN</span>
                        <h2 style="font-size: 1.8rem; font-weight: bold; color: var(--gold); margin: 0;">{{ $reservation->service->name }}</h2>
                    </div>
                    <span style="font-size: 2.2rem; color: #37332a; line-height: 1;">✂</span>
                </div>

                <p style="margin-bottom: 32px; font-size: 0.88rem; line-height: 1.6; color: #9d968b;">{{ $reservation->service->benefit }}</p>

                @if ($reservation->isConfirmedOrPaid() && $reservation->status !== 'Selesai' && $reservation->estimatedWaitTime())
                    <div class="wait-time-banner" style="background: rgba(212, 175, 55, 0.08); border: 1px solid rgba(212, 175, 55, 0.25); border-radius: 8px; padding: 16px 20px; margin-bottom: 32px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 42px; height: 42px; border-radius: 50%; background: rgba(212, 175, 55, 0.15); display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">⏳</div>
                            <div>
                                <span style="font-size: 0.68rem; font-weight: 700; color: var(--gold); text-transform: uppercase; letter-spacing: 0.08em; display: block; margin-bottom: 2px;">ESTIMASI WAKTU TUNGGU</span>
                                <div style="font-size: 1.15rem; font-weight: 700; color: #fff;">
                                    <span data-wait-countdown="{{ $reservation->reserved_at->timestamp }}" data-ends-timestamp="{{ $reservation->ends_at->timestamp }}">
                                        {{ $reservation->estimatedWaitTime() }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div style="font-size: 0.75rem; color: #a09888; background: #181818; padding: 6px 14px; border-radius: 20px; border: 1px solid #333; font-weight: 500;">
                            Sebelum Layanan
                        </div>
                    </div>
                @endif

                <!-- Time and Date grid -->
                <div class="reservation-split-row" style="margin-bottom: 32px;">
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 8px;">WAKTU</span>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 1.25rem; font-weight: bold; color: #eee;">
                            <span style="color: var(--gold); font-size: 1.2rem;">⏱</span> {{ $reservation->reserved_at->format('H:i') }} - {{ $reservation->ends_at->format('H:i') }}
                        </div>
                    </div>
                    <div>
                        <span style="font-size: 0.72rem; font-weight: 600; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 8px;">TANGGAL</span>
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 1.25rem; font-weight: bold; color: #eee;">
                            <span style="color: var(--gold); font-size: 1.2rem;">📅</span> {{ $reservation->reserved_at->translatedFormat('d F Y') }}
                        </div>
                    </div>
                </div>

                <!-- Divider line -->
                <div style="height: 1px; background: #232323; margin: 32px 0;"></div>

                <!-- Assigned Capster Row -->
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div class="capster-photo--{{ $reservation->capster->slug }}" style="width: 54px; height: 54px; border-radius: 6px; background-size: cover; background-position: center; border: 1px solid #3c3523;"></div>
                        <div>
                            <span style="font-size: 0.65rem; font-weight: 600; color: #8c8577; letter-spacing: 0.08em; display: block; margin-bottom: 2px; text-transform: uppercase;">CAPSTER YANG DITUGASKAN</span>
                            <h4 style="font-size: 1.15rem; font-weight: bold; color: #eee; margin: 0;">{{ $reservation->capster->name }}</h4>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 6px; font-size: 0.85rem; color: #8c8577;">
                        <span style="color: var(--gold);">★</span> {{ number_format($reservation->capster->average_rating, 1) }} ({{ $reservation->capster->reviews_count }} Ulasan)
                    </div>
                </div>

                <!-- Beri Ulasan / Review Form -->
                @if ($canReview)
                    <div class="review-form-section-new">
                        <div class="review-divider-new"></div>
                        <h3 class="review-panel-title">Beri Ulasan Anda</h3>
                        <form method="POST" action="{{ route('reservations.review.store', $reservation) }}" class="review-form-new">
                            @csrf
                            <div class="rating-input-row-new">
                                <span>Rating Pelayanan</span>
                                <div class="star-rating-picker-new">
                                    @for($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" {{ old('rating') == $i ? 'checked' : '' }} required>
                                        <label for="star{{ $i }}" title="{{ $i }} bintang">★</label>
                                    @endfor
                                </div>
                            </div>
                            @error('rating')<small class="field-error">{{ $message }}</small>@enderror

                            <div class="comment-input-new">
                                <textarea name="comment" placeholder="Bagaimana hasil potongan rambut Anda? (Minimal 8 karakter)" required minlength="8">{{ old('comment') }}</textarea>
                                @error('comment')<small class="field-error">{{ $message }}</small>@enderror
                            </div>

                            <input type="hidden" name="title" value="Ulasan Reservasi">

                            <button type="submit" class="btn btn-gold btn-kirim-ulasan">Kirim Ulasan</button>
                        </form>
                    </div>
                @elseif ($reservation->review)
                    <!-- Tampilkan Ulasan yang Sudah Ada -->
                    <div class="review-form-section-new">
                        <div class="review-divider-new"></div>
                        <h3 class="review-panel-title">Ulasan Anda</h3>
                        <div class="existing-review-box-new">
                            <div class="existing-review-rating">
                                @for($i = 1; $i <= 5; $i++)
                                    <span class="{{ $i <= $reservation->review->rating ? 'stars-gold' : 'stars-grey' }}">★</span>
                                @endfor
                                <span class="review-date-new">{{ $reservation->review->created_at->translatedFormat('d F Y') }}</span>
                            </div>
                            <p class="existing-review-comment">"{{ $reservation->review->comment }}"</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan (Sidebar) -->
        <div class="reservation-sidebar-column">
            <!-- Ringkasan Pembayaran -->
            <div class="summary-card-payment-new">
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 24px;">
                    <h3 style="margin: 0; font-size: 1.2rem; font-weight: bold; color: #eee;">Ringkasan</h3>
                    <span style="font-size: 0.72rem; color: #8c8577;">ID: {{ str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="payment-bill-stack-new">
                    <div class="bill-row-new">
                        <span>Layanan ({{ $reservation->service->name }})</span>
                        <strong>Rp {{ number_format($reservation->subtotal, 0, ',', '.') }}</strong>
                    </div>
                    <div class="bill-row-new">
                        <span>Biaya Admin</span>
                        <strong>Rp {{ number_format($reservation->fee, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div style="height: 1px; background: #282828; margin: 20px 0;"></div>
                
                <div class="total-row-new" style="margin-bottom: 24px; border: 0; padding: 0;">
                    <span style="font-size: 0.65rem; color: #8c8577; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 4px;">TOTAL</span>
                    <strong class="total-amount-gold-new" style="font-size: 1.8rem; font-weight: bold; color: var(--gold);">Rp {{ number_format($reservation->total, 0, ',', '.') }}</strong>
                </div>

                @if ($reservation->status === 'Menunggu Pembayaran')
                    <div style="margin-top: 16px; margin-bottom: 8px; text-align: center; width: 100%;">
                        <span class="countdown-badge" style="padding: 8px 16px !important; font-size: 0.8rem !important; width: 100% !important; justify-content: center !important;" data-remaining-seconds="{{ max(0, $reservation->created_at->addMinutes(10)->timestamp - now()->timestamp) }}">
                            ⏱ Sisa Waktu Bayar: <span class="countdown-timer">--:--</span>
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px; width: 100%;">
                        @if ($reservation->payment_url)
                            <a class="btn btn-gold btn-pay-now-new" style="margin: 0 !important; width: 100% !important; min-width: 0 !important; min-height: 44px !important; display: flex; align-items: center; justify-content: center;" href="{{ $reservation->payment_url }}">Bayar Sekarang</a>
                        @endif
                        <form action="{{ route('reservations.cancel', $reservation) }}" method="POST" style="width: 100%;">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-cancel" style="min-width: 0 !important; width: 100% !important; min-height: 44px !important;" onclick="return confirm('Apakah Anda yakin ingin membatalkan reservasi ini?')">Batal</button>
                        </form>
                    </div>
                @elseif ($reservation->status === 'Dibatalkan')
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px; width: 100%;">
                        <a class="btn btn-gold" style="margin: 0 !important; width: 100% !important; min-width: 0 !important; min-height: 44px !important; display: flex; align-items: center; justify-content: center;" href="{{ route('booking.services') }}">Pesan Kembali</a>
                    </div>
                @elseif ($reservation->payment_status !== 'Lunas' && $reservation->payment_status !== 'Kedaluwarsa' && $reservation->payment_url)
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px; width: 100%;">
                        <a class="btn btn-gold btn-pay-now-new" style="margin: 0 !important; width: 100% !important; min-width: 0 !important; min-height: 44px !important; display: flex; align-items: center; justify-content: center;" href="{{ $reservation->payment_url }}">Bayar Sekarang</a>
                    </div>
                @endif

                <p class="payment-note-new" style="margin-top: 24px;">Pembayaran aman melalui gateway terenkripsi.</p>
                <div class="payment-icons-row-new" style="margin-bottom: 24px;">
                    <span class="payment-icon-item">💳</span>
                    <span class="payment-icon-item">🏦</span>
                    <span class="payment-icon-item">🏛️</span>
                </div>


            </div>
        </div>
    </div>
</div>
<script>
(() => {
    const updateWaitTimes = () => {
        document.querySelectorAll('[data-wait-countdown]').forEach(el => {
            const targetTs = parseInt(el.dataset.waitCountdown) * 1000;
            const endsTs = el.dataset.endsTimestamp ? parseInt(el.dataset.endsTimestamp) * 1000 : null;
            const now = Date.now();
            const diffMs = targetTs - now;

            const banner = el.closest('.wait-time-banner');

            if (endsTs && now > endsTs) {
                if (banner) banner.style.display = 'none';
                return;
            }

            if (endsTs && now >= targetTs && now <= endsTs) {
                el.textContent = 'Waktu layanan tiba';
                return;
            }

            if (diffMs <= 0) {
                el.textContent = 'Waktu layanan tiba';
                return;
            }

            const totalSeconds = Math.floor(diffMs / 1000);
            const days = Math.floor(totalSeconds / 86400);
            const hours = Math.floor((totalSeconds % 86400) / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);

            let parts = [];
            if (days > 0) parts.push(`${days} Hari`);
            if (hours > 0) parts.push(`${hours} Jam`);
            if (minutes > 0 || parts.length === 0) parts.push(`${minutes} Menit`);

            el.textContent = parts.join(' ');
        });
    };
    updateWaitTimes();
    setInterval(updateWaitTimes, 10000);

    document.querySelectorAll('[data-remaining-seconds]').forEach(el => {
        let remaining = parseInt(el.dataset.remainingSeconds);
        const timerText = el.querySelector('.countdown-timer');
        if (isNaN(remaining) || remaining <= 0) {
            if (timerText) timerText.textContent = '00:00';
            return;
        }
        const updateTimer = () => {
            if (remaining <= 0) {
                if (timerText) timerText.textContent = '00:00';
                window.location.reload();
                return;
            }
            let minutes = Math.floor(remaining / 60);
            let seconds = remaining % 60;
            if (timerText) {
                timerText.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            }
            remaining--;
            setTimeout(updateTimer, 1000);
        };
        updateTimer();
    });
})();
</script>
@endsection
