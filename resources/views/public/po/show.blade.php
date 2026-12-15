@extends('layouts.app')

@section('title', $period->name)

@section('content')
<div class="hero rounded-4 p-4 mb-4">
    <div class="row align-items-center">
        <div class="col-lg-7">
            <span class="badge rounded-pill bg-light text-dark mb-2">Art Market</span>
            <h1 class="display-6 fw-bold">{{ $period->name }}</h1>
            <p class="mb-3">{{ $period->description }}</p>
            <div class="d-flex flex-wrap gap-2">
                <span class="status-pill {{ $period->is_published && $period->isOpen() ? 'status-open' : 'status-closed' }}">{{ $period->status_label }}</span>
            </div>
        </div>
        <div class="col-lg-5 text-center">
            @if ($period->banner_image)
                <img src="{{ asset('storage/' . $period->banner_image) }}" class="img-fluid rounded-4" alt="{{ $period->name }}">
            @else
                <div class="bg-light rounded-4 p-5 text-dark">
                    <strong>October Art Market</strong>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="row g-4">
            @foreach ($products as $product)
                <div class="col-md-6" id="product-{{ $product->id }}">
                    <div class="product-card h-100">
                        <div class="p-3">
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" class="product-image rounded-3 mb-3" alt="{{ $product->name }}">
                            @else
                                <div class="product-image product-image-placeholder rounded-3 mb-3">Foto belum tersedia</div>
                            @endif
                            <div class="d-flex justify-content-between gap-2 align-items-center">
                                <div>
                                    <h5 class="mb-1">{{ $product->name }}</h5>
                                    <span class="badge text-bg-light">{{ $product->category ?? 'Merchandise' }}</span>
                                </div>
                                <span class="fw-bold text-dark">Rp {{ number_format($product->base_price, 0, ',', '.') }}</span>
                            </div>
                            <p class="text-muted small mb-3">{{ $product->description }}</p>
                            <form method="POST" action="{{ route('public.po.cart', ['slug' => $period->slug]) }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <div class="mb-2">
                                    <label class="form-label small">Varian</label>
                                    <select name="variant_id" class="form-select form-select-sm">
                                        <option value="">Tanpa varian</option>
                                        @foreach ($product->variants as $variant)
                                            <option value="{{ $variant->id }}">{{ $variant->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="input-group input-group-sm mb-3">
                                    <span class="input-group-text">Qty</span>
                                    <input type="number" name="quantity" value="1" min="1" class="form-control">
                                </div>
                                <button class="btn btn-dark w-100" type="submit" {{ ! $period->isOpen() ? 'disabled' : '' }}><i class="bi bi-bag-plus me-1" aria-hidden="true"></i>Tambah ke Keranjang</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="col-lg-4">
        <div class="nav-card p-4">
            <h5>Informasi PO</h5>
            <ul class="list-unstyled mt-3 mb-0">
                <li><strong>Mulai:</strong> {{ $period->start_at->format('d M Y H:i') }} WIB</li>
                <li><strong>Ditutup:</strong> {{ $period->end_at->format('d M Y H:i') }} WIB</li>
            </ul>
            @if ($period->isOpen())
                <a href="{{ route('public.po.cart.show', ['slug' => $period->slug]) }}" class="btn btn-outline-dark mt-3 w-100">
                    <i class="bi bi-basket me-1" aria-hidden="true"></i>Keranjang
                    <span class="badge rounded-pill bg-primary ms-1" aria-label="{{ $cartCount }} item">{{ $cartCount }}</span>
                </a>
            @else
                <div class="alert alert-warning mt-3 mb-0">PO belum dibuka atau sudah berakhir.</div>
            @endif
        </div>
    </div>
</div>
@endsection
