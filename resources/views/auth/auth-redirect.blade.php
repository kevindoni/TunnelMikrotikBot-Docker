<x-guest-layout title="Mengalihkan">
    <div class="col-xl-5 col-lg-6 col-md-8">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-body text-center">
                <span class="app-auth-icon"><i data-feather="loader"></i></span>
                <h3 class="fw-light mb-2">Berhasil Masuk!</h3>
                <p class="small text-gray-600 mb-3">Anda sedang diarahkan ke dashboard...</p>
                <a class="btn btn-primary" href="{{ route('dashboard') }}">
                    <i data-feather="arrow-right" class="me-1"></i> Lanjut ke Dashboard
                </a>
            </div>
        </div>
    </div>
</x-guest-layout>
