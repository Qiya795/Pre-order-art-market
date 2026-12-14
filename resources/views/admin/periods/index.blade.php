@extends('layouts.app')

@section('title', 'Periode PO')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Periode Pre-Order</h2>
    <a href="{{ route('admin.periods.create') }}" class="btn btn-dark"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Tambah Periode</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th>Mulai</th>
                        <th>Berakhir</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($periods as $period)
                        <tr>
                            <td>{{ $period->name }}</td>
                            <td>/po/{{ $period->slug }}</td>
                            <td>{{ $period->start_at->format('d M Y H:i') }}</td>
                            <td>{{ $period->end_at->format('d M Y H:i') }}</td>
                            <td><span class="status-pill {{ $period->is_published ? 'status-open' : 'status-pending' }}">{{ $period->status_label }}</span></td>
                            <td>
                                <a href="{{ route('admin.periods.edit', $period) }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</a>
                                <form action="{{ route('admin.periods.destroy', $period) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
