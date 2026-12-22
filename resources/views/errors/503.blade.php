@section('title', 'Layanan Tidak Tersedia')
<x-error-layout>
    <span class="app-error-code">Error 503 &middot; Service Unavailable</span>
    <h1 class="mb-3">Layanan sedang dalam pemeliharaan</h1>
    <p class="lead text-muted mb-4">Layanan sedang dalam perbaikan atau maintenance. Silakan coba lagi nanti.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 24rem;"
        src="{{ asset('assets/img/illustrations/503-error-service-unavailable.svg') }}" alt="Ilustrasi 503 Service Unavailable" />
    <div class="app-error-actions">
        <a class="btn btn-primary" href="{{ url('/') }}">
            <i data-feather="arrow-left" class="me-1"></i> Kembali ke Beranda
        </a>
    </div>
</x-error-layout>
