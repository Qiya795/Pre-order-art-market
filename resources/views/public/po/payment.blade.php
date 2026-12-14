@extends('layouts.app')

@section('title', 'Pembayaran')
@section('backUrl', route('public.po.home', $period->slug))

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-9 col-lg-10">
        <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        @if ($order->order_status === 'cancelled')
                            <span class="small text-uppercase fw-semibold text-primary">Status pesanan</span>
                            <h1 class="h2 mt-2 mb-2">Pesanan dibatalkan</h1>
                            <p class="text-muted mb-0">Pesanan ini tidak lagi memerlukan pembayaran.</p>
                        @else
                            <span class="small text-uppercase fw-semibold text-primary">Satu langkah lagi</span>
                            <h1 class="h2 mt-2 mb-2">Selesaikan pembayaran</h1>
                            <p class="text-muted mb-0">Pindai QRIS lalu kirim bukti pembayaran untuk konfirmasi.</p>
                        @endif
                    </div>
                    <div class="text-md-end">
                        <span class="d-block small text-muted mb-1">Kode pesanan</span>
                        <span class="fw-semibold">{{ $order->order_code }}</span>
                        @if ($order->order_status === 'cancelled')
                            <span class="status-pill status-closed d-block mt-2">Pesanan dibatalkan</span>
                        @elseif ($order->payment_status === 'verified')
                            <span class="status-pill status-open d-block mt-2">Pembayaran terverifikasi</span>
                        @elseif ($order->payment_status === 'rejected')
                            <span class="status-pill status-closed d-block mt-2">Perlu unggah ulang</span>
                        @elseif ($order->payment_proof)
                            <span class="status-pill status-pending d-block mt-2">Menunggu verifikasi</span>
                        @else
                            <span class="status-pill status-pending d-block mt-2">Menunggu pembayaran</span>
                        @endif
                    </div>
                </div>

                @if ($order->order_status === 'cancelled')
                    <div class="alert alert-secondary" role="status">
                        <h2 class="h5 mb-1">Pesanan telah dibatalkan</h2>
                        <p class="mb-0">Kamu tidak perlu melanjutkan pembayaran untuk pesanan ini.</p>
                    </div>
                    <a class="btn btn-dark" href="{{ route('home') }}">
                        <i class="bi bi-house-door me-1" aria-hidden="true"></i>Kembali ke Beranda
                    </a>
                @elseif ($order->payment_status === 'verified')
                    <div class="alert alert-success" role="status">
                        <h2 class="h5 mb-1">Pembayaran berhasil dikonfirmasi</h2>
                        <p class="mb-0">Pesananmu akan segera diproses.</p>
                    </div>
                    <a class="btn btn-dark" href="{{ route('home') }}">
                        <i class="bi bi-house-door me-1" aria-hidden="true"></i>Kembali ke Beranda
                    </a>
                @elseif ($order->payment_status === 'pending' && $order->payment_proof)
                    <div class="alert alert-success" role="status">
                        <h2 class="h5 mb-1">Bukti pembayaran berhasil dikirim</h2>
                        <p class="mb-0">Bukti transfer sedang menunggu konfirmasi admin.</p>
                    </div>
                    <a class="btn btn-dark" href="{{ route('home') }}">
                        <i class="bi bi-house-door me-1" aria-hidden="true"></i>Kembali ke Beranda
                    </a>
                @else
                    <div class="row g-4 align-items-stretch">
                        <div class="col-lg-5">
                            <div class="nav-card rounded-4 p-4 h-100 text-center">
                                <p class="small text-uppercase fw-semibold text-muted mb-3">Pindai untuk membayar</p>
                                <div class="payment-qr-frame">
                                    <img src="{{ asset('images/qris.jpeg') }}" alt="Kode QRIS GoPay Merchant">
                                </div>
                                <p class="small text-muted mt-3 mb-0">Buka aplikasi pembayaran pilihanmu dan pindai kode QRIS.</p>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="d-flex flex-column h-100">
                                <div class="nav-card rounded-4 p-4 mb-3">
                                    <p class="small text-muted mb-1">Nominal pembayaran (sesuai total pesanan):</p>
                                    <p class="h2 fw-bold text-primary mb-2">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                                    <p class="small text-muted mb-0">Pastikan nominal pembayaran sesuai sebelum menyelesaikan transaksi.</p>
                                </div>

                                @if ($order->payment_status === 'rejected' && $order->payment_proof)
                                    <div class="alert alert-warning mb-3" role="status">
                                        Bukti pembayaran sebelumnya belum dapat diverifikasi. Silakan unggah bukti yang benar.
                                    </div>
                                @endif

                                <form class="nav-card rounded-4 p-4 mt-auto" method="POST" enctype="multipart/form-data" action="{{ route('public.po.payment.proof', ['slug' => $period->slug, 'order' => $order->payment_token]) }}">
                                    @csrf
                                    <label class="form-label fw-semibold" for="payment_proof">Unggah bukti transfer</label>
                                    <input type="file" id="payment_proof" name="payment_proof" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                    <small class="form-text text-muted d-block mt-2">Format JPG, PNG, atau WEBP · Maksimal 5 MB</small>
                                    <button type="submit" class="btn btn-dark w-100 mt-3">
                                        <i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>Kirim Bukti Pembayaran
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @if ($order->order_status === 'pending' && $order->payment_status === 'pending' && ! $order->payment_proof)
                        <form class="text-end mt-3" method="POST" action="{{ route('public.po.payment.cancel', ['slug' => $period->slug, 'order' => $order->payment_token]) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger">Batalkan Pesanan</button>
                        </form>
                    @endif
                @endif

                <p class="small text-muted border-top pt-3 mt-4 mb-0">
                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                    Simpan tautan pembayaran ini. Tautan diperlukan untuk mengecek status pesanan.
                </p>
            </div>
        </section>
    </div>
</div>
@endsection
