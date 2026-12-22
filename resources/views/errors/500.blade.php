@section('title', 'Kesalahan Server')
<x-error-layout>
    <span class="app-error-code">Error 500 &middot; Server Error</span>
    <h1 class="mb-3">Terjadi kesalahan pada server</h1>
    <p class="lead text-muted mb-4">Kami sedang menangani gangguan ini. Silakan coba lagi beberapa saat lagi.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 24rem;"
        src="{{ asset('assets/img/illustrations/500-internal-server-error.svg') }}" alt="Ilustrasi 500 Server Error" />
    <div class="app-error-actions">
        <a class="btn btn-primary" href="{{ url('/') }}">
            <i data-feather="arrow-left" class="me-1"></i> Kembali ke Beranda
        </a>
        <a class="btn btn-light text-primary" href="{{ url()->current() }}">
            <i data-feather="refresh-cw" class="me-1"></i> Coba Lagi
        </a>
    </div>
</x-error-layout>
