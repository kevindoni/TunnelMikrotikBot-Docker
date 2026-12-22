<x-guest-layout title="Konfirmasi Password">
    <div class="col-xl-5 col-lg-6 col-md-8 col-sm-11">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-header">
                <span class="app-auth-icon"><i data-feather="shield"></i></span>
                <h3 class="fw-light mb-1">Konfirmasi Password</h3>
                <p class="small text-gray-500 mb-0">Area ini terlindungi. Masukkan password akun Anda untuk melanjutkan.</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('password.confirm') }}" data-loading>
                    @csrf
                    <div class="mb-3">
                        <label class="small mb-1" for="password">Password</label>
                        <div class="input-group input-group-joined">
                            <span class="input-group-text"><i data-feather="lock"></i></span>
                            <input class="form-control @error('password') is-invalid @enderror" id="password"
                                name="password" type="password" placeholder="Masukkan password"
                                autocomplete="current-password" required autofocus />
                            <button class="btn btn-light border" type="button" data-toggle-password="#password"
                                aria-label="Tampilkan password"><i data-feather="eye"></i></button>
                        </div>
                        @error('password')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit" data-loading-text="Memverifikasi...">
                        <i data-feather="check-circle" class="me-1"></i> Konfirmasi &amp; Lanjutkan
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
