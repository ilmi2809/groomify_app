@extends('layouts.app', ['title' => 'Riwayat Reservasi · Groomify'])

@section('content')
<div class="container history-page-new">
    <header class="history-heading"><div><h1>Riwayat Reservasi</h1><p>Kelola sesi grooming premium Anda, baik yang lalu maupun yang akan datang.</p></div></header>

    <section class="history-card-list">
        @forelse ($history as $item)
            @php
                $isUnpaid = $item->payment_status !== 'Lunas';
                $isUpcoming = $item->reserved_at->isFuture() && $item->status !== 'Dibatalkan' && $item->status !== 'Selesai';
                $category = $isUpcoming ? 'upcoming' : 'completed';
                $month = strtoupper($item->reserved_at->translatedFormat('M'));
            @endphp
              <article class="appointment-card" style="cursor: pointer;" data-history-card data-category="{{ $category }}" data-search="{{ strtolower($item->service->name.' '.$item->capster->name) }}" onclick="if(!event.target.closest('a') && !event.target.closest('form')) window.location.href='{{ route('reservations.show', $item) }}'">
                <div class="appointment-date"><span>{{ $month }}</span><strong>{{ $item->reserved_at->format('d') }}</strong></div>
                <div class="appointment-info">
                    <div class="appointment-badges" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        @if ($item->status === 'Dibatalkan')
                            <span style="background: #250d0d; color: #ff5e5e; border: 1px solid #7c1a1a;">Dibatalkan</span>
                        @else
                            <span>{{ $isUpcoming ? 'Mendatang' : 'Selesai' }}</span>
                            <span class="{{ $isUnpaid ? 'is-unpaid' : 'is-paid' }}">{{ $isUnpaid ? 'Belum Bayar' : 'Lunas' }}</span>
                            @if ($item->status === 'Menunggu Pembayaran')
                                <span class="countdown-badge" data-remaining-seconds="{{ max(0, $item->created_at->addMinutes(10)->timestamp - now()->timestamp) }}">
                                    ⏱ Sisa Waktu Bayar: <span class="countdown-timer">--:--</span>
                                </span>
                            @endif
                            @if ($item->isConfirmedOrPaid() && $item->status !== 'Selesai' && $item->estimatedWaitTime())
                                <span class="wait-time-badge" style="background: rgba(212, 175, 55, 0.15); color: var(--gold); border: 1px solid rgba(212, 175, 55, 0.3); padding: 2px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    ⏳ Waktu Tunggu: <span data-wait-countdown="{{ $item->reserved_at->timestamp }}" data-ends-timestamp="{{ $item->ends_at->timestamp }}">{{ $item->estimatedWaitTime() }}</span>
                                </span>
                            @endif
                        @endif
                    </div>
                    <strong>{{ $item->service->name }}</strong>
                    <p>♙ Capster : {{ $item->capster->name }}</p>
                    @if ($item->isConfirmedOrPaid() && $item->status !== 'Selesai' && $item->estimatedWaitTime())
                        <p style="color: var(--gold); font-size: 0.82rem; margin-top: 4px; font-weight: 600;">
                            ⏳ Estimasi Waktu Tunggu: <span data-wait-countdown="{{ $item->reserved_at->timestamp }}" data-ends-timestamp="{{ $item->ends_at->timestamp }}">{{ $item->estimatedWaitTime() }}</span>
                        </p>
                    @endif
                </div>
                <div class="appointment-action">
                    <b>Rp{{ number_format($item->total, 0, ',', '.') }}</b>
                    @if ($item->status === 'Dibatalkan')
                        <a class="btn btn-outline" href="{{ route('booking.services') }}">Pesan Kembali</a>
                    @elseif ($item->status === 'Menunggu Pembayaran')
                        <div class="appointment-buttons" style="display: flex; flex-direction: column; gap: 8px; width: 193px;">
                            @if ($item->payment_url)
                                <a class="btn btn-gold" style="min-width: 0 !important; width: 100% !important;" href="{{ $item->payment_url }}">Bayar Sekarang</a>
                            @endif
                            <form action="{{ route('reservations.cancel', $item) }}" method="POST" style="width: 100%;">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-cancel" style="min-width: 0 !important; width: 100% !important;" onclick="return confirm('Apakah Anda yakin ingin membatalkan reservasi ini?')">Batal</button>
                            </form>
                        </div>
                    @elseif ($isUpcoming)
                        <a class="btn btn-outline" href="{{ route('reservations.show', $item) }}">Lihat Detail</a>
                    @else
                        <a class="btn btn-outline" href="{{ route('booking.services') }}">Pesan Kembali</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="history-empty-state"><h2>Tidak Ada Riwayat</h2><p>Reservasi Anda akan tampil di sini setelah booking berhasil dibuat.</p><a class="btn btn-gold" href="{{ route('booking.services') }}">Reservasi Sekarang</a></div>
        @endforelse
    </section>
</div>
<script>
(() => {
    const updateWaitTimes = () => {
        document.querySelectorAll('[data-wait-countdown]').forEach(el => {
            const targetTs = parseInt(el.dataset.waitCountdown) * 1000;
            const endsTs = el.dataset.endsTimestamp ? parseInt(el.dataset.endsTimestamp) * 1000 : null;
            const now = Date.now();
            const diffMs = targetTs - now;

            const container = el.closest('.wait-time-badge') || el.closest('p');

            if (endsTs && now > endsTs) {
                if (container) container.style.display = 'none';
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
