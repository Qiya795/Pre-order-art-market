@extends('layouts.app')

@section('title', 'Detail Pesanan')
@section('backUrl', request('from') === 'history' ? route('admin.orders.history') : route('admin.orders.index'))

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-3">{{ $order->order_code }}</h3>
                <h5>Data Pembeli</h5>
                <p class="mb-2"><strong>Nama:</strong> {{ $order->customer->full_name }}</p>
                <p class="mb-2"><strong>Email:</strong> {{ $order->customer->email }}</p>
                <p class="mb-2"><strong>WhatsApp:</strong> {{ $order->customer->whatsapp }}</p>
                <p class="mb-4"><strong>Total:</strong> Rp {{ number_format($order->total, 0, ',', '.') }}</p>

                <div class="border rounded p-3 mb-4">
                    <h6>Edit Data Pembeli</h6>
                    <form method="POST" action="{{ route('admin.orders.customer.update', $order) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="buyer-name">Nama</label>
                                <input id="buyer-name" class="form-control @error('full_name') is-invalid @enderror" name="full_name" value="{{ old('full_name', $order->customer->full_name) }}" maxlength="255" required>
                                @error('full_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="buyer-email">Email</label>
                                <input id="buyer-email" class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', $order->customer->email) }}" maxlength="255" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="buyer-whatsapp">No. WhatsApp</label>
                                <input id="buyer-whatsapp" class="form-control @error('whatsapp') is-invalid @enderror" type="tel" name="whatsapp" value="{{ old('whatsapp', $order->customer->whatsapp) }}" maxlength="30" required>
                                @error('whatsapp')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <button class="btn btn-outline-dark mt-3" type="submit"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Simpan Data Pembeli</button>
                    </form>
                </div>

                <div class="mb-4">
                    <h5>Bukti Transfer</h5>
                    @if ($order->payment_proof)
                        <a href="{{ route('admin.orders.payment-proof', $order) }}" target="_blank" rel="noopener"><i class="bi bi-image me-1" aria-hidden="true"></i>Lihat bukti transfer</a>
                    @else
                        <p class="text-muted mb-0">Pembeli belum mengunggah bukti transfer.</p>
                    @endif
                </div>

                <a class="btn btn-outline-primary mb-4" href="{{ route('admin.orders.gmail', $order) }}" target="_blank" rel="noopener noreferrer" aria-label="Tulis email di Gmail">
                    <i class="bi bi-envelope me-1" aria-hidden="true"></i>Gmail
                </a>

                <table class="table">
                    <thead>
                        <tr><th>Produk</th><th>Kategori</th><th>Qty</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    {{ $item->product_name_snapshot }}
                                    @if ($item->variant_name_snapshot)
                                        <div class="small text-muted">{{ $item->variant_name_snapshot }}</div>
                                    @endif
                                </td>
                                <td>{{ $item->category_snapshot ?? 'Lainnya' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="nav-card p-4">
            <h5>Update Status</h5>
            <form id="order-status-form" method="POST" action="{{ route('admin.orders.update', $order) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Status Pembayaran</label>
                    <select class="form-select" name="payment_status">
                        <option value="pending" {{ $order->payment_status == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="verified" {{ $order->payment_status == 'verified' ? 'selected' : '' }}>Verified</option>
                        <option value="rejected" {{ $order->payment_status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status Pesanan</label>
                    <select class="form-select" name="order_status">
                        <option value="pending" {{ $order->order_status == 'pending' ? 'selected' : '' }}>Menunggu</option>
                        <option value="confirmed" {{ $order->order_status == 'confirmed' ? 'selected' : '' }}>Dikonfirmasi</option>
                        <option value="on_process" {{ $order->order_status == 'on_process' ? 'selected' : '' }}>On Process (barang sedang dibuat)</option>
                        <option value="shipping" {{ in_array($order->order_status, ['shipping', 'shipped'], true) ? 'selected' : '' }}>Shipping (barang sudah dikirim)</option>
                        <option value="delivered" {{ $order->order_status == 'delivered' ? 'selected' : '' }}>Delivered (barang sudah sampai)</option>
                        <option value="completed" {{ $order->order_status == 'completed' ? 'selected' : '' }}>Selesai</option>
                        <option value="cancelled" {{ $order->order_status == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <button class="btn btn-dark w-100" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        document.getElementById('order-status-form')?.addEventListener('submit', (event) => {
            if (event.currentTarget.elements.order_status.value === 'cancelled'
                && !window.confirm('Yakin ingin membatalkan pesanan ini? Data transaksi tetap disimpan di riwayat.')) {
                event.preventDefault();
            }
        });
    </script>
@endpush
