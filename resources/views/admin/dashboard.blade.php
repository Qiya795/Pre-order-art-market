@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <span class="small text-uppercase fw-semibold text-primary">Ringkasan hari ini</span>
        <h1 class="h2 mt-2 mb-1">Selamat datang, {{ auth()->user()->name }}</h1>
        <p class="text-muted mb-0">Pantau perkembangan Art Market dari sini.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <article class="card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <span class="rounded-3 bg-primary-subtle text-primary p-3 fs-5"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
                <div>
                    <p class="small text-muted mb-1">Periode PO</p>
                    <p class="h3 fw-bold mb-0">{{ $periods->count() }}</p>
                    <small class="text-muted">Semua periode</small>
                </div>
            </div>
        </article>
    </div>
    <div class="col-md-4">
        <article class="card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <span class="rounded-3 bg-warning-subtle text-warning-emphasis p-3 fs-5"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                <div>
                    <p class="small text-muted mb-1">Produk</p>
                    <p class="h3 fw-bold mb-0">{{ $products->count() }}</p>
                    <small class="text-muted">Semua produk</small>
                </div>
            </div>
        </article>
    </div>
    <div class="col-md-4">
        <article class="card h-100">
            <div class="card-body d-flex align-items-center gap-3 p-4">
                <span class="rounded-3 bg-success-subtle text-success p-3 fs-5"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                <div>
                    <p class="small text-muted mb-1">Pesanan terbaru</p>
                    <p class="h3 fw-bold mb-0">{{ $orders->count() }}</p>
<<<<<<< HEAD
=======
                    <small class="text-muted">Maksimal 10 pesanan</small>
>>>>>>> 297422705371bda51c8492070b2259212dfb05ff
                </div>
            </div>
        </article>
    </div>
</div>

<section class="card">
    <div class="card-body border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 p-4">
        <div>
            <h2 class="h5 mb-1">Pesanan Terbaru</h2>
            <p class="small text-muted mb-0">Periksa pesanan yang masuk dan status pembayarannya.</p>
        </div>
        <a class="btn btn-outline-dark btn-sm" href="{{ route('admin.orders.index') }}">Lihat semua <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Kode pesanan</th>
                    <th>Pembeli</th>
                    <th>Status pembayaran</th>
                    <th class="pe-4 text-end"><span class="visually-hidden">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="ps-4">
                            <a class="fw-semibold text-decoration-none" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a>
                        </td>
                        <td>{{ $order->customer?->full_name ?? '-' }}</td>
                        <td><span class="badge text-bg-secondary">{{ ucfirst($order->payment_status) }}</span></td>
                        <td class="pe-4 text-end">
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.orders.show', $order) }}" aria-label="Lihat pesanan {{ $order->order_code }}">
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-center text-muted py-5" colspan="4">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
