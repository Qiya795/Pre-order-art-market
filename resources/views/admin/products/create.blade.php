@extends('layouts.app')

@section('title', 'Tambah Produk')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-4">Tambah Produk</h3>
                <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('admin.products._form')
                    <button class="btn btn-dark mt-4">Simpan Produk</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
