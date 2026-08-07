@extends('layouts.app', ['title' => 'Groomify'])

@section('content')
<div class="container page-stack page-stack-home dark-home">
    <section class="hero-section hero-dark">
        <span class="eyebrow eyebrow-pill">◎ &nbsp; SENI PRESISI</span>
        <h1 class="hero-title">Pesan <span>Capster</span> Favorit Anda Kapan Saja</h1>
        <p class="hero-text">Rasakan puncak perawatan pria di mana keahlian teknis bertemu dengan relaksasi kelas atas. Potongan rambut presisi, disesuaikan dengan identitas unik Anda.</p>
        <a class="btn btn-gold btn-cta" href="{{ route('booking.services') }}">Reservasi Sekarang</a>
    </section>

    <section class="content-section" id="layanan">
        <div class="section-heading"><div><h2>Layanan Elite Grooming</h2><p>Pilihan perawatan terbaik untuk profesional modern.</p></div></div>
        <div class="home-services-grid">
            @foreach ($services as $service)
                <article class="service-card home-service-card">
                    <div class="service-card-body">

                        <span class="service-icon">{{ $loop->iteration === 1 ? '✂' : ($loop->iteration === 2 ? '☻' : '♧') }}</span>
                        <h3>{{ $service->name }}</h3><p>{{ $service->benefit }}</p>
                        <div class="service-price-line"><strong>{{ $service->display_price }}</strong><a class="service-add" href="{{ route('booking.services', ['service_id' => $service->id]) }}">+</a></div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="content-section" id="capster">
        <div class="section-heading"><div><h2>Capster Kami</h2><p>Presisi, gaya, dan seni dari tangan-tangan paling terampil di kota ini.</p></div></div>
        <div class="capster-grid-home">
            @foreach ($capsters as $capster)
                <article class="capster-showcase-card">
                    <div class="capster-showcase-photo capster-photo--{{ $capster->slug }}"></div>
                    <div class="capster-showcase-body">
                        <div class="capster-showcase-top"><h3>{{ $capster->name }}</h3><span class="capster-rating">TERSEDIA</span></div>
                        <p class="capster-role-line">{{ $capster->role }}</p><p class="capster-exp">★ {{ number_format($capster->average_rating, 1) }} ({{ $capster->reviews_count }} ulasan)</p>
                        <a class="btn btn-outline" href="{{ route('booking.services', ['capster_id' => $capster->id]) }}">Reservasi Sekarang</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="why-section"><div class="why-photo"></div><div><h2>Mengapa Pria Modern Memilih Groomify</h2><div class="why-points"><p><strong>◉ &nbsp; Ketersediaan Real-Time</strong><br>Lihat jadwal aktual capster favorit Anda dan pesan dalam hitungan detik tanpa panggilan telepon.</p><p><strong>★ &nbsp; Master Bersertifikat</strong><br>Setiap capster menjalani pemeriksaan teknis yang ketat untuk memastikan kualitas premium yang konsisten.</p><p><strong>↻ &nbsp; Pengarsipan Gaya</strong><br>Kami menyimpan catatan dan foto preferensi Anda sehingga Anda mendapatkan potongan yang sempurna, setiap saat.</p></div></div></section>
</div>
@endsection
