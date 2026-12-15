@extends('layouts.app')

@section('title', 'Rekap Produksi')
@section('backUrl', route('admin.orders.index'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h2 class="mb-1">Rekap Produksi</h2>
        <p class="text-muted mb-0">
            Jumlah barang yang perlu dibuat dari pesanan aktif
            @if ($period)
                pada periode {{ $period->name }} (PO berakhir {{ $period->end_at->format('d M Y, H:i') }}).
            @else
                pada semua periode.
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-success" href="{{ route('admin.production-summary.export', request()->only('period_id')) }}">
            <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Unduh Excel
        </a>
        <a class="btn btn-outline-dark" href="{{ route('admin.orders.index') }}">
            <i class="bi bi-receipt me-1" aria-hidden="true"></i>Lihat Pesanan
        </a>
    </div>
</div>

<form method="GET" action="{{ route('admin.production-summary') }}" class="row g-2 align-items-end mb-4">
    <div class="col-md-6 col-lg-4">
        <label class="form-label" for="production-period">Periode PO</label>
        <select class="form-select" name="period_id" id="production-period">
            <option value="">Semua periode</option>
            @foreach ($periods as $availablePeriod)
                <option value="{{ $availablePeriod->id }}" @selected($period?->id === $availablePeriod->id)>
                    {{ $availablePeriod->name }} — berakhir {{ $availablePeriod->end_at->format('d M Y') }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-dark" type="submit">Tampilkan Rekap</button></div>
</form>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="nav-card p-4 h-100">
            <div class="text-muted small">Total unit perlu dibuat</div>
            <div class="display-6 fw-bold">{{ number_format($totalUnits, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

@forelse ($categories as $category)
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h3 class="h5 mb-0">{{ $category['name'] }}</h3>
            <span class="badge text-bg-dark">{{ number_format($category['products']->sum('quantity'), 0, ',', '.') }} unit</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Produk</th><th>Varian</th><th class="text-end">Jumlah perlu dibuat</th></tr>
                </thead>
                <tbody>
                    @foreach ($category['products'] as $name => $product)
                        <tr>
                            <td class="fw-semibold">{{ $name }}</td>
                            <td>
                                @foreach ($product['variants'] as $variant)
                                    <div>{{ $variant->variant_name_snapshot ?: 'Tanpa varian' }}</div>
                                @endforeach
                            </td>
                            <td class="text-end fw-bold">{{ number_format($product['quantity'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@empty
    <div class="alert alert-info">Belum ada item pesanan untuk direkap.</div>
@endforelse

<p class="small text-muted">Pesanan yang sudah selesai atau dibatalkan tidak dihitung. Periode yang sudah berakhir tetap direkap selama pesanannya belum selesai; perubahan kategori produk tidak mengubah kategori pada pesanan lama.</p>
@endsection
