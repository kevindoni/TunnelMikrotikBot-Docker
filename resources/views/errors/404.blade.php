@section('title', 'Halaman Tidak Ditemukan')
<x-error-layout>
    <span class="app-error-code">Error 404 &middot; Not Found</span>
    <h1 class="mb-3">Halaman tidak ditemukan</h1>
    <p class="lead text-muted mb-4">Halaman yang Anda cari tidak ditemukan atau sudah dipindahkan.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 24rem;"
        src="{{ asset('assets/img/illustrations/404-error-with-a-cute-animal.svg') }}" alt="Ilustrasi 404 Not Found" />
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
