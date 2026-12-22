@section('title', 'Sesi Kedaluwarsa')
<x-error-layout>
    <span class="app-error-code">Error 419 &middot; Page Expired</span>
    <h1 class="mb-3">Sesi halaman telah kedaluwarsa</h1>
    <p class="lead text-muted mb-4">Halaman terlalu lama dibuka. Muat ulang halaman dan coba lagi.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 22rem;"
        src="{{ asset('assets/img/illustrations/at-work.svg') }}" alt="Ilustrasi halaman kedaluwarsa" />
    <div class="app-error-actions">
        <a class="btn btn-primary" href="{{ url()->current() }}">
            <i data-feather="refresh-cw" class="me-1"></i> Muat Ulang Halaman
        </a>
        <a class="btn btn-light text-primary" href="{{ url('/') }}">
            <i data-feather="arrow-left" class="me-1"></i> Kembali ke Beranda
        </a>
    </div>
</x-error-layout>
