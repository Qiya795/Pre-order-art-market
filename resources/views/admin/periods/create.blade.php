@extends('layouts.app')

@section('title', 'Tambah Periode')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-4">Tambah Periode PO</h3>
                <form method="POST" action="{{ route('admin.periods.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><input class="form-control" name="name" placeholder="Nama periode" required></div>
                        <div class="col-md-6"><input class="form-control" name="slug" placeholder="Slug unik"></div>
                        <div class="col-12"><textarea class="form-control" name="description" rows="4" placeholder="Deskripsi"></textarea></div>
                        <div class="col-md-6"><input class="form-control" type="datetime-local" name="start_at" required></div>
                        <div class="col-md-6"><input class="form-control" type="datetime-local" name="end_at" required></div>
                        <div class="col-12"><input class="form-control" type="file" name="banner_image"></div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published">
                                <label class="form-check-label" for="is_published">Publikasikan periode</label>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-dark mt-4">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
