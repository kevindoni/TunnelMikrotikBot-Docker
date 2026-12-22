<x-guest-layout title="Daftar Akun">
    <div class="col-xl-8 col-lg-9">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-header">
                <span class="app-auth-icon"><i data-feather="user-plus"></i></span>
                <h3 class="fw-light mb-1">Buat Akun Baru</h3>
                <p class="small text-gray-500 mb-0">Lengkapi data berikut untuk mulai menggunakan layanan tunnel.</p>
            </div>
            <div class="card-body">
                <form action="{{ route('register') }}" method="post" data-loading>
                    @csrf
                    <div class="row gx-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="small mb-1" for="name">Nama Lengkap</label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name"
                                    name="name" type="text" value="{{ old('name') }}" placeholder="Nama lengkap"
                                    autocomplete="name" required />
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="small mb-1" for="phone">Nomor Handphone</label>
                                <input class="form-control @error('phone') is-invalid @enderror" id="phone"
                                    name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}"
                                    placeholder="628xxxxxxxxxx" autocomplete="tel" required />
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="row gx-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="small mb-1" for="username">Username</label>
                                <input class="form-control @error('username') is-invalid @enderror" id="username"
                                    name="username" type="text" value="{{ old('username') }}"
                                    placeholder="username anda" autocomplete="username" required />
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="small mb-1" for="email">Alamat Email</label>
                                <input class="form-control @error('email') is-invalid @enderror" id="email"
                                    name="email" type="email" value="{{ old('email') }}"
                                    placeholder="nama@email.com" autocomplete="email" required />
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="row gx-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="small mb-1" for="password">Password</label>
                                <div class="input-group">
                                    <input class="form-control @error('password') is-invalid @enderror" id="password"
                                        name="password" type="password" placeholder="Minimal 8 karakter"
                                        autocomplete="new-password" data-password-strength="#passwordStrength" required />
                                    <button class="btn btn-light border" type="button" data-toggle-password="#password"
                                        aria-label="Tampilkan password"><i data-feather="eye"></i></button>
                                </div>
                                <div class="app-strength" id="passwordStrength">
                                    <div class="progress">
                                        <div class="progress-bar bg-danger" style="width: 0%;"></div>
                                    </div>
                                    <span class="app-strength-label text-gray-500">Kosong</span>
                                </div>
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="small mb-1" for="password_confirmation">Konfirmasi Password</label>
                                <input class="form-control @error('password_confirmation') is-invalid @enderror"
                                    id="password_confirmation" name="password_confirmation" type="password"
                                    placeholder="Ulangi password" autocomplete="new-password" required />
                                @error('password_confirmation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" id="terms" type="checkbox" value="1" required />
                        <label class="form-check-label small" for="terms">
                            Saya menyetujui
                            <a href="{{ route('pages.terms') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a>
                            dan
                            <a href="{{ route('pages.privacy') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>.
                        </label>
                    </div>
                    <button class="btn btn-primary w-100" type="submit" data-loading-text="Membuat akun...">
                        <i data-feather="user-plus" class="me-1"></i> Daftar Sekarang
                    </button>
                </form>
            </div>
            <div class="card-footer">
                Sudah punya akun? <a href="{{ route('login') }}" class="fw-600">Masuk di sini</a>
            </div>
        </div>
    </div>
</x-guest-layout>
