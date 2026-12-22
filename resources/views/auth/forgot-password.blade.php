<x-guest-layout title="Lupa Password">
    <div class="col-xl-5 col-lg-6 col-md-8 col-sm-11">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-header">
                <span class="app-auth-icon"><i data-feather="key"></i></span>
                <h3 class="fw-light mb-1">Lupa Password</h3>
                <p class="small text-gray-500 mb-0">Kami akan mengirim tautan reset ke email Anda.</p>
            </div>
            <div class="card-body">
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('password.email') }}" data-loading>
                    @csrf
                    <div class="mb-3">
                        <label class="small mb-1" for="email">Alamat Email</label>
                        <div class="input-group input-group-joined">
                            <span class="input-group-text"><i data-feather="mail"></i></span>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                                type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                                autocomplete="email" autofocus required />
                        </div>
                        @error('email')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit" data-loading-text="Mengirim tautan...">
                        <i data-feather="send" class="me-1"></i> Kirim Tautan Reset
                    </button>
                </form>
            </div>
            <div class="card-footer">
                Ingat password Anda? <a href="{{ route('login') }}" class="fw-600">Kembali ke halaman masuk</a>
            </div>
        </div>
    </div>
</x-guest-layout>
