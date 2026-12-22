<x-guest-layout title="Reset Password">
    <div class="col-xl-5 col-lg-6 col-md-8 col-sm-11">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-header">
                <span class="app-auth-icon"><i data-feather="refresh-cw"></i></span>
                <h3 class="fw-light mb-1">Atur Ulang Password</h3>
                <p class="small text-gray-500 mb-0">Buat password baru untuk akun Anda.</p>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('password.update') }}" data-loading>
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}" />
                    <input type="hidden" name="email" value="{{ old('email', $request->email) }}" />

                    <div class="mb-3">
                        <label class="small mb-1" for="email">Alamat Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" type="email"
                            value="{{ old('email', $request->email) }}" disabled />
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="small mb-1" for="password">Password Baru</label>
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
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="small mb-1" for="password_confirmation">Konfirmasi Password Baru</label>
                        <input class="form-control @error('password_confirmation') is-invalid @enderror"
                            id="password_confirmation" name="password_confirmation" type="password"
                            placeholder="Ulangi password baru" autocomplete="new-password" required />
                        @error('password_confirmation')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit" data-loading-text="Menyimpan...">
                        <i data-feather="save" class="me-1"></i> Simpan Password Baru
                    </button>
                </form>
            </div>
            <div class="card-footer">
                Sudah ingat password? <a href="{{ route('login') }}" class="fw-600">Masuk sekarang</a>
            </div>
        </div>
    </div>
</x-guest-layout>
