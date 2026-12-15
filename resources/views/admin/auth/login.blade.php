@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 mt-5">
            <div class="card-body p-5">
                <h2 class="icon-heading mb-3"><i class="bi bi-person-lock" aria-hidden="true"></i>Login</h2>
<<<<<<< HEAD
=======
                <p class="text-muted">Masuk untuk mengelola periode PO, produk, dan pesanan. Pendaftaran akun tidak tersedia.</p>
>>>>>>> 297422705371bda51c8492070b2259212dfb05ff
                <form method="POST" action="{{ route('admin.login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input id="password" type="password" name="password" class="form-control" required>
                    </div>
                    <button class="btn btn-dark w-100"><i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Masuk</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
