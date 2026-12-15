@extends('layouts.app')

@section('title', $isHistory ? 'Riwayat Pesanan' : 'Pesanan Aktif')
@section('backUrl', route('admin.dashboard'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>{{ $isHistory ? 'Riwayat Pesanan' : 'Pesanan Aktif' }}</h2>
    @if ($isHistory)
        <a href="{{ route('admin.orders.export', request()->only('search')) }}" class="btn btn-outline-dark"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>Export CSV</a>
    @endif
</div>

<form method="GET" action="{{ $isHistory ? route('admin.orders.history') : route('admin.orders.index') }}" class="row g-2 mb-3">
    <div class="col-sm-8 col-md-5">
        <label class="visually-hidden" for="order-search">Cari email pembeli atau kode pesanan</label>
        <input id="order-search" class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Cari email pembeli atau kode pesanan">
    </div>
    <div class="col-auto"><button class="btn btn-outline-dark" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button></div>
    @if (request()->filled('search'))
        <div class="col-auto"><a class="btn btn-link" href="{{ $isHistory ? route('admin.orders.history') : route('admin.orders.index') }}">Bersihkan</a></div>
    @endif
</form>

<div class="table-responsive card border-0 shadow-sm">
    <table class="table mb-0 align-middle">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pembeli</th>
                <th>Periode</th>
                <th>Total</th>
                <th>Status pembayaran</th>
                <th>Status pesanan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->order_code }}</td>
                    <td>
                        <div>{{ $order->customer?->full_name ?? '-' }}</div>
                        <div class="small text-muted">{{ $order->customer?->email ?? '-' }}</div>
                    </td>
                    <td>{{ $order->preorderPeriod?->name ?? '-' }}</td>
                    <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge bg-secondary">{{ $order->payment_status }}</span>
                    </td>
                    <td><span class="badge text-bg-secondary">{{ $order->order_status_label }}</span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('admin.orders.show', ['order' => $order, 'from' => $isHistory ? 'history' : 'active']) }}" class="btn btn-sm btn-outline-dark" title="Detail dan edit pesanan" aria-label="Detail dan edit pesanan {{ $order->order_code }}"><i class="bi bi-eye" aria-hidden="true"></i></a>
                            @if ($order->payment_proof)
                                <a href="{{ route('admin.orders.payment-proof', $order) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener noreferrer" title="Lihat bukti transfer" aria-label="Lihat bukti transfer pesanan {{ $order->order_code }}"><i class="bi bi-image" aria-hidden="true"></i></a>
                            @endif
                            @if ($order->customer?->whatsapp_chat_url)
                                <a href="{{ $order->customer->whatsapp_chat_url }}" class="btn btn-sm btn-success" target="_blank" rel="noopener noreferrer" title="Chat pembeli di WhatsApp" aria-label="Chat {{ $order->customer->full_name }} di WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
                            @endif
                            <a href="{{ route('admin.orders.gmail', $order) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener noreferrer" title="Tulis email di Gmail" aria-label="Tulis email di Gmail untuk {{ $order->customer?->full_name }}"><i class="bi bi-envelope" aria-hidden="true"></i></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ $isHistory ? 'Belum ada riwayat pesanan.' : 'Tidak ada pesanan aktif.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
