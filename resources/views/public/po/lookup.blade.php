@extends('layouts.app')

@section('title', 'Cek Pesanan')
@section('backUrl', route('home'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h2 class="mb-2">Cek Pesanan</h2>
        <p class="text-muted mb-4">Masukkan email yang digunakan saat membuat pesanan untuk melihat status pesanan.</p>
        <form method="POST" action="{{ route('public.po.status.search') }}" class="row g-3 mb-4">
            @csrf
            <div class="col-md-8">
                <label class="form-label" for="lookup-email">Email saat memesan</label>
                <input id="lookup-email" type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="email" required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button class="btn btn-dark" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari Pesanan</button>
            </div>
        </form>

        @include('public.po._whatsapp-help', ['message' => 'Ada kendala saat cek pesanan? Chat kami lewat WhatsApp.'])

        @if ($searched && $orders->isNotEmpty())
            @foreach ($orders as $order)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div><strong>Pesanan</strong><br><small class="text-muted">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</small></div>
                            <span class="badge text-bg-secondary">{{ ucfirst($order->payment_status) }}</span>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6"><strong>Status pesanan:</strong> {{ $order->order_status_label }}</div>
                            <div class="col-sm-6"><strong>Total:</strong> Rp {{ number_format($order->total, 0, ',', '.') }}</div>
                        </div>
                        <h6>Produk</h6>
                        <ul class="mb-0">
                            @foreach ($order->items as $item)
                                <li>{{ $item->product_name_snapshot }} ({{ $item->category_snapshot ?? 'Lainnya' }})@if ($item->variant_name_snapshot) — {{ $item->variant_name_snapshot }}@endif x {{ $item->quantity }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
            @include('public.po._whatsapp-help', ['message' => 'Masih ada kendala dengan pesanan? Hubungi kami lewat WhatsApp.'])
        @elseif ($searched)
            <div class="alert alert-info">Belum ada pesanan yang terdaftar dengan email tersebut.</div>
            @include('public.po._whatsapp-help', ['message' => 'Perlu bantuan mencari pesanan? Chat kami lewat WhatsApp.'])
        @endif
    </div>
</div>
@endsection
