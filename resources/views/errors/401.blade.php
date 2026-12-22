@section('title', 'Tidak Terautentikasi')
<x-error-layout>
    <span class="app-error-code">Error 401 &middot; Unauthorized</span>
    <h1 class="mb-3">Anda perlu login terlebih dahulu</h1>
    <p class="lead text-muted mb-4">Halaman yang Anda tuju hanya dapat diakses setelah masuk ke akun Anda.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 22rem;"
        src="{{ asset('assets/img/illustrations/401-error-unauthorized.svg') }}" alt="Ilustrasi 401 Unauthorized" />
    <div class="app-error-actions">
        <a class="btn btn-primary" href="{{ url('/login') }}">
            <i data-feather="log-in" class="me-1"></i> Ke Halaman Login
        </a>
        <a class="btn btn-light text-primary" href="{{ url('/') }}">
            <i data-feather="arrow-left" class="me-1"></i> Kembali ke Beranda
        </a>
    </div>
</x-error-layout>
