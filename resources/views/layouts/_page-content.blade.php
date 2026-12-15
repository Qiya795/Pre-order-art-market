@unless (request()->routeIs('home', 'admin.dashboard'))
    <div class="back-bar mb-3">
        <button type="button" id="page-back" class="btn btn-outline-secondary" data-fallback-url="{{ $backUrl }}" data-back-action="{{ request()->routeIs('admin.login') ? 'fallback' : 'history' }}">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali
        </button>
    </div>
@endunless

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@yield('content')
