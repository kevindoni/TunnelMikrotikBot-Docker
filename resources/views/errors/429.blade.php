@section('title', 'Terlalu Banyak Permintaan')
<x-error-layout>
    <span class="app-error-code">Error 429 &middot; Too Many Requests</span>
    <h1 class="mb-3">Terlalu banyak permintaan</h1>
    <p class="lead text-muted mb-4">Anda mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu beberapa saat lalu coba lagi.</p>
    <img class="img-fluid px-3 mb-2" style="max-width: 22rem;"
        src="{{ asset('assets/img/illustrations/processing.svg') }}" alt="Ilustrasi terlalu banyak permintaan" />
    <div class="app-error-actions">
        <a class="btn btn-primary" href="{{ url('/') }}">
            <i data-feather="arrow-left" class="me-1"></i> Kembali ke Beranda
        </a>
    </div>
</x-error-layout>
