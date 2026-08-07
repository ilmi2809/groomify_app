@extends('layouts.app', ['title' => 'Beri Review · GROOMIFY'])

@section('content')
    <div class="container review-page">
        <section class="review-header">
            <h1>Bagaimana pengalaman Anda hari ini?</h1>
            <div class="review-summary-chip">
                <span class="summary-avatar capster-avatar--{{ $reservation->capster->slug }}"></span>
                <div>
                    <strong>{{ $reservation->capster->name }}</strong>
                    <p>{{ $reservation->service->name }} · {{ $reservation->reserved_at->translatedFormat('d M Y') }}</p>
                </div>
            </div>
        </section>

        <form class="review-page-form" method="POST" action="{{ route('reservations.review.store', $reservation) }}">
            @csrf
            <section class="panel panel-light review-score-panel">
                <span class="service-subtitle">Beri Rating Keseluruhan</span>
                <label>
                    <select name="rating" required>
                        <option value="">Pilih rating</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} Bintang</option>
                        @endfor
                    </select>
                    @error('rating')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
            </section>

            <section class="panel panel-light">
                <h2>Apa yang paling Anda sukai dari {{ $reservation->capster->name }}?</h2>
                <div class="tag-list">
                    <span>Sangat Ramah</span>
                    <span>Sangat Detail</span>
                    <span>Tepat Waktu</span>
                    <span>Konsultasi Terbaik</span>
                    <span>Kebersihan Terjaga</span>
                </div>
            </section>

            <section class="panel panel-light">
                <label class="review-comment-label">
                    <span>Judul Ulasan</span>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="Contoh: Hasilnya rapih dan nyaman">
                    @error('title')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
                <label class="review-comment-label">
                    <span>Ulasan Anda</span>
                    <textarea name="comment" rows="6" placeholder="Ceritakan pengalaman Anda...">{{ old('comment') }}</textarea>
                    @error('comment')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>
            </section>

            <div class="split-actions split-actions-footer">
                <button class="btn btn-dark" type="submit">Kirim Ulasan</button>
                <a class="btn btn-outline" href="{{ route('reservations.show', $reservation) }}">Nanti Saja</a>
            </div>
        </form>
    </div>
@endsection
