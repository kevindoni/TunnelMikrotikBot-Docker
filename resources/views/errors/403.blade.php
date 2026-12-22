@section('title', 'Akses Ditolak')
<x-error-layout>
    <span class="app-error-code">Error 403 &middot; Forbidden</span>
    <h1 class="mb-3">Akses ditolak</h1>
    <p class="lead text-muted mb-4">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 22rem;"
        src="{{ asset('assets/img/illustrations/403-error-forbidden.svg') }}" alt="Ilustrasi 403 Forbidden" />
    <div class="app-error-actions">
        <a class="btn btn-primary" href="{{ url('/') }}">
            <i data-feather="arrow-left" class="me-1"></i> Kembali ke Beranda
        </a>
        @auth
            <a class="btn btn-light text-primary" href="{{ url('/dashboard') }}">
                <i data-feather="home" class="me-1"></i> Ke Dashboard
            </a>
        @endauth
    </div>
</x-error-layout>
