@extends('layouts.app')

@section('title', 'Keranjang')
@section('backUrl', route('public.po.home', $period->slug))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="mb-1">Keranjang</h2>
                <p class="text-muted mb-0">{{ $period->name }}</p>
            </div>
            <a class="btn btn-outline-dark" href="{{ route('public.po.home', $period->slug) }}">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Lanjut Belanja
            </a>
        </div>

        @if (count($items))
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Kategori / Varian</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                                <th><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php($total = 0)
                            @foreach ($items as $item)
                                @php($lineTotal = $item['product']->base_price * $item['quantity'])
                                @php($total += $lineTotal)
                                <tr>
                                    <td class="fw-semibold">{{ $item['product']->name }}</td>
                                    <td>
                                        <span class="badge text-bg-light">{{ $item['product']->category ?? 'Merchandise' }}</span>
                                        @if ($item['variant'])
                                            <div class="small text-muted mt-1">{{ $item['variant']->name }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($item['product']->base_price, 0, ',', '.') }}</td>
                                    <td class="text-center">{{ $item['quantity'] }}</td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($lineTotal, 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('public.po.cart.remove', $period->slug) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="cart_key" value="{{ $item['key'] }}">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus {{ $item['product']->name }} dari keranjang">
                                                <i class="bi bi-trash" aria-hidden="true"></i><span class="d-none d-md-inline ms-1">Hapus</span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Subtotal produk</th>
                                <th class="text-end text-nowrap">Rp {{ number_format($total, 0, ',', '.') }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-outline-dark" href="{{ route('public.po.home', $period->slug) }}">Lanjut Belanja</a>
                @if ($period->isOpen())
                    <a class="btn btn-dark" href="{{ route('public.po.checkout', $period->slug) }}">
                        Lanjut ke Checkout<i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                @else
                    <span class="btn btn-secondary disabled">PO belum dibuka atau sudah berakhir</span>
                @endif
            </div>
        @else
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-basket display-5 text-muted" aria-hidden="true"></i>
                    <h4 class="mt-3">Keranjang masih kosong</h4>
                    <p class="text-muted">Pilih merchandise yang ingin dipesan terlebih dahulu.</p>
                    <a class="btn btn-dark" href="{{ route('public.po.home', $period->slug) }}">Lihat Produk</a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
