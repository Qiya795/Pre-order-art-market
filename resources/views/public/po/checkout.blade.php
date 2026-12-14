@extends('layouts.app')

@section('title', 'Checkout')
@section('backUrl', route('public.po.home', $period->slug))

@section('content')
@php
    $subtotal = collect($items)->sum(fn ($item) => $item['product']->base_price * $item['quantity']);
@endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-2">Data Pembeli</h3>
                <p class="text-muted mb-4">Isi nama, email, dan nomor WhatsApp. Detail pengiriman akan dikirim oleh admin melalui Gmail.</p>
                <form method="POST" action="{{ route('public.po.checkout.store', ['slug' => $period->slug]) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="full_name">Nama lengkap</label>
                            <input class="form-control" id="full_name" name="full_name" value="{{ old('full_name') }}" autocomplete="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="whatsapp">Nomor WhatsApp</label>
                            <input class="form-control" id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp') }}" autocomplete="tel" required>
                        </div>
                    </div>
                    <button class="btn btn-dark mt-4" type="submit"><i class="bi bi-credit-card me-1" aria-hidden="true"></i>Lanjutkan ke Pembayaran</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="nav-card p-4">
            <h5 class="icon-heading"><i class="bi bi-bag-check" aria-hidden="true"></i>Ringkasan Pesanan</h5>
            <ul class="list-unstyled mt-3">
                @foreach ($items as $item)
                    <li class="d-flex justify-content-between gap-3 mb-2">
                        <span>{{ $item['product']->name }} <small class="text-muted">({{ $item['product']->category ?? 'Merchandise' }})</small> x {{ $item['quantity'] }}</span>
                        <span class="text-nowrap">Rp {{ number_format($item['product']->base_price * $item['quantity'], 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
            <hr>
            <div class="d-flex justify-content-between fs-5"><span>Total</span><strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></div>
        </div>
    </div>
</div>
@endsection
