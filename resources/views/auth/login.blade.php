<x-guest-layout title="Masuk">
    <div class="col-xl-5 col-lg-6 col-md-8 col-sm-11">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-header">
                <span class="app-auth-icon"><i data-feather="log-in"></i></span>
                <h3 class="fw-light mb-1">Masuk ke Akun</h3>
                <p class="small text-gray-500 mb-0">Gunakan email dan password yang terdaftar.</p>
            </div>
            <div class="card-body">
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form action="{{ route('login') }}" method="post" data-loading>
                    @csrf
                    <div class="mb-3">
                        <label class="small mb-1" for="email">Alamat Email</label>
                        <div class="input-group input-group-joined">
                            <span class="input-group-text"><i data-feather="mail"></i></span>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                                type="email" value="{{ old('email') }}" placeholder="nama@email.com"
                                autocomplete="username" autofocus required />
                        </div>
                        @error('email')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="small mb-1" for="password">Password</label>
                            @if (Route::has('password.request'))
                                <a class="small" href="{{ route('password.request') }}">Lupa password?</a>
                            @endif
                        </div>
                        <div class="input-group input-group-joined">
                            <span class="input-group-text"><i data-feather="lock"></i></span>
                            <input class="form-control @error('password') is-invalid @enderror" id="password"
                                name="password" type="password" placeholder="Masukkan password"
                                autocomplete="current-password" required />
                            <button class="btn btn-light border" type="button" data-toggle-password="#password"
                                aria-label="Tampilkan password"><i data-feather="eye"></i></button>
                        </div>
                        @error('password')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" id="remember" type="checkbox" name="remember"
                            value="1" {{ old('remember') ? 'checked' : '' }} />
                        <label class="form-check-label small" for="remember">Ingat saya di perangkat ini</label>
                    </div>
                    <button class="btn btn-primary w-100" type="submit" data-loading-text="Memeriksa...">
                        <i data-feather="log-in" class="me-1"></i> Masuk
                    </button>
                </form>
            </div>
            <div class="card-footer">
                Belum punya akun? <a href="{{ route('register') }}" class="fw-600">Daftar gratis</a>
            </div>
        </div>

        <ul class="app-auth-features">
            <li><i data-feather="shield"></i> Koneksi terenkripsi</li>
            <li><i data-feather="server"></i> 3 port akses dalam 1 tunnel</li>
            <li><i data-feather="clock"></i> Monitoring masa aktif</li>
        </ul>
    </div>
</x-guest-layout>
