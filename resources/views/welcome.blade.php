@extends('layouts.app')

@section('title', 'Art Market')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <section class="hero rounded-4 p-4 p-lg-5 mb-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-light text-dark mb-3">ART MARKET · PRE-ORDER MERCHANDISE</span>
<<<<<<< HEAD
                    <h1 class="display-6 fw-bold mb-3">A Little Piece of Art,<br class="d-none d-md-block"> A Story to Keep.</h1><br class="d-none d-md-block">
                    <h4 class="mb-3 bold-white-50 ">Temukan merchandise dari karya dan cerita favoritmu.</h4>
                    <p class="mb-4 text-white-50">Koleksi pilihan, dibuat untuk menemani hal-hal yang kamu sukai. Pesan melalui periode pre-order yang tersedia.</p>
=======
                    <h1 class="display-6 fw-bold mb-3">Karya favoritmu,<br class="d-none d-md-block"> dibuat penuh cerita.</h1>
                    <p class="mb-4 text-white-50">Temukan koleksi art merchandise pilihan dan pesan selama periode pre-order berlangsung.</p>
>>>>>>> 297422705371bda51c8492070b2259212dfb05ff
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-dark" href="#periode-po">Jelajahi Periode <i class="bi bi-arrow-down ms-2" aria-hidden="true"></i></a>
                        <a class="btn btn-outline-light" href="{{ route('public.po.status') }}"><i class="bi bi-search me-1" aria-hidden="true"></i>Cek Pesanan</a>
                    </div>
                </div>
                <div class="col-lg-4 d-flex justify-content-center">
                    <div class="brand-mark welcome-mark p-0 overflow-hidden">
                        <img class="brand-logo-image" src="{{ asset('images/qyra-studio-logo.jpeg') }}" alt="Logo Qyra Studio">
                    </div>
                </div>
            </div>
        </section>

        <section id="periode-po" class="mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                <div>
                    <span class="small text-uppercase fw-semibold text-primary">Koleksi pilihan</span>
                    <h2 class="h3 mb-0 mt-1">Periode Pre-Order</h2>
                </div>
                <span class="text-muted small">Pilih koleksi untuk melihat produk</span>
            </div>

            @if ($periods->isEmpty())
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-calendar2-heart display-5 text-muted" aria-hidden="true"></i>
                        <h3 class="h5 mt-3 mb-2">Belum ada periode yang dibuka</h3>
                        <p class="text-muted mb-0">Silakan cek kembali nanti untuk melihat koleksi terbaru.</p>
                    </div>
                </div>
            @else
                <div class="row g-3">
                    @foreach ($periods as $period)
                        <div class="{{ $periods->count() === 1 ? 'col-lg-8 mx-auto' : 'col-md-6' }}">
                            <article class="card border-0 shadow-sm rounded-4 h-100">
                                <div class="card-body d-flex flex-column p-4">
                                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                        <div>
                                            <span class="small text-uppercase text-primary fw-semibold">Koleksi Art Market</span>
                                            <h3 class="h4 mt-2 mb-0">{{ $period->name }}</h3>
                                        </div>
                                        <span class="status-pill {{ $period->is_published && $period->isOpen() ? 'status-open' : 'status-closed' }}">
                                            {{ $period->status_label }}
                                        </span>
                                    </div>
                                    <p class="text-muted mb-4">{{ $period->description }}</p>
                                    <div class="d-flex align-items-center gap-2 text-muted small mb-4 mt-auto">
                                        <i class="bi bi-calendar3 text-primary" aria-hidden="true"></i>
                                        <span>{{ $period->start_at->format('d M Y') }} – {{ $period->end_at->format('d M Y') }}</span>
                                    </div>
                                    <a href="{{ route('public.po.home', ['slug' => $period->slug]) }}" class="btn btn-dark w-100">
                                        Lihat Produk <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-label="Cara memesan">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="nav-card rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <i class="bi bi-bag text-primary fs-5" aria-hidden="true"></i>
                            <span class="fs-4 fw-bold text-primary-emphasis opacity-50">01</span>
                        </div>
                        <h3 class="h6">Pilih favoritmu</h3>
                        <p class="text-muted small mb-0">Pilih produk, varian, dan jumlah yang kamu inginkan.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="nav-card rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <i class="bi bi-receipt text-primary fs-5" aria-hidden="true"></i>
                            <span class="fs-4 fw-bold text-primary-emphasis opacity-50">02</span>
                        </div>
                        <h3 class="h6">Selesaikan pesanan</h3>
                        <p class="text-muted small mb-0">Isi data singkat dan lakukan pembayaran dengan aman.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="nav-card rounded-4 p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <i class="bi bi-box-seam text-primary fs-5" aria-hidden="true"></i>
                            <span class="fs-4 fw-bold text-primary-emphasis opacity-50">03</span>
                        </div>
                        <h3 class="h6">Kami buat untukmu</h3>
                        <p class="text-muted small mb-0">Pantau progres pesanan sampai tiba di tanganmu.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="mt-5" aria-labelledby="kontak-heading">
            <div class="mb-3">
                <span class="small text-uppercase fw-semibold text-primary">Tetap terhubung</span>
                <h2 class="h3 mb-1 mt-1" id="kontak-heading">Ikuti Art market</h2>
                <p class="text-muted mb-0">Lihat karya terbaru atau hubungi kami melalui kanal pilihanmu.</p>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <a class="nav-card d-flex align-items-center gap-3 rounded-4 p-3 h-100 text-decoration-none text-reset" href="https://www.tiktok.com/@qyra.studio?_r=1&amp;_t=ZS-9CDSnPGxmTc" target="_blank" rel="noopener noreferrer" aria-label="Kunjungi Qyra Studio di TikTok">
                        <i class="bi bi-tiktok fs-4 text-primary" aria-hidden="true"></i>
                        <span class="flex-grow-1">
                            <strong class="d-block">TikTok</strong>
                            <span class="small text-muted">@qyra.studio</span>
                        </span>
                        <i class="bi bi-arrow-up-right text-muted" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="col-md-4">
                    <a class="nav-card d-flex align-items-center gap-3 rounded-4 p-3 h-100 text-decoration-none text-reset" href="https://www.instagram.com/qyra.studio?avpt=MXEwM3FxeHFubGNlbw==" target="_blank" rel="noopener noreferrer" aria-label="Kunjungi Qyra Studio di Instagram">
                        <i class="bi bi-instagram fs-4 text-primary" aria-hidden="true"></i>
                        <span class="flex-grow-1">
                            <strong class="d-block">Instagram</strong>
                            <span class="small text-muted">@qyra.studio</span>
                        </span>
                        <i class="bi bi-arrow-up-right text-muted" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="col-md-4">
                    <a class="nav-card d-flex align-items-center gap-3 rounded-4 p-3 h-100 text-decoration-none text-reset" href="https://wa.me/6285159997905" target="_blank" rel="noopener noreferrer" aria-label="Hubungi Qyra Studio melalui WhatsApp di 085159997905">
                        <i class="bi bi-whatsapp fs-4 text-primary" aria-hidden="true"></i>
                        <span class="flex-grow-1">
                            <strong class="d-block">WhatsApp</strong>
                            <span class="small text-muted">085159997905</span>
                        </span>
                        <i class="bi bi-arrow-up-right text-muted" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
