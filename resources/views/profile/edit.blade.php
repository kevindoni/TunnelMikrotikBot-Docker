<x-app-layout title="Profile & Password" icon="user">
    <x-slot name="header">
        <x-page-header title="Profile & Password" icon="user"
            :subtitle="auth()->user()->name . ' · ' . auth()->user()->roleLabel()"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Profile & Password', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Kembali
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $passwordTabActive = $errors->has('current_password') || $errors->has('new_password');
    @endphp

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4 shadow-sm">
                <div class="card-header border-bottom">
                    <ul class="nav nav-tabs card-header-tabs" id="cardTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ $passwordTabActive ? '' : 'active' }}" id="overview-tab" href="#overview"
                                data-bs-toggle="tab" role="tab" aria-controls="overview"
                                aria-selected="{{ $passwordTabActive ? 'false' : 'true' }}">
                                <i data-feather="user" class="me-1"></i> Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $passwordTabActive ? 'active' : '' }}" id="password-tab" href="#password"
                                data-bs-toggle="tab" role="tab" aria-controls="password"
                                aria-selected="{{ $passwordTabActive ? 'true' : 'false' }}">
                                <i data-feather="lock" class="me-1"></i> Password
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="cardTabContent">
                        <div class="tab-pane fade {{ $passwordTabActive ? '' : 'show active' }}" id="overview" role="tabpanel"
                            aria-labelledby="overview-tab">
                            <h5 class="card-title">Perbaharui Data Profile</h5>
                            <p class="text-muted small">Perubahan username dan nomor handphone langsung diterapkan ke akun Anda.</p>
                            <form action="{{ route('profile.update', $user) }}" method="post" data-loading>
                                @csrf
                                @method('put')
                                <div class="mb-3">
                                    <label class="small mb-1" for="username">Username</label>
                                    <input class="form-control @error('username') is-invalid @enderror" id="username"
                                        name="username" type="text" placeholder="Username anda"
                                        value="{{ old('username', $user->username) }}" />
                                    @error('username')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label class="small mb-1" for="name">Nama Lengkap</label>
                                    <input class="form-control" id="name" type="text" value="{{ $user->name }}" disabled />
                                </div>
                                <div class="mb-3">
                                    <label class="small mb-1" for="email">Alamat Email</label>
                                    <input class="form-control" id="email" type="email" value="{{ $user->email }}" disabled />
                                    <div class="form-text">Email tidak dapat diubah dari halaman ini.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="small mb-1" for="phone">Nomor Handphone</label>
                                    <input class="form-control @error('phone') is-invalid @enderror" id="phone"
                                        type="text" name="phone" placeholder="Nomor handphone anda"
                                        value="{{ old('phone', $user->phone) }}" />
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button class="btn btn-primary" type="submit" data-loading-text="Menyimpan...">
                                    <i data-feather="save" class="me-1"></i> Simpan Perubahan
                                </button>
                            </form>
                        </div>
                        <div class="tab-pane fade {{ $passwordTabActive ? 'show active' : '' }}" id="password" role="tabpanel"
                            aria-labelledby="password-tab">
                            <h5 class="card-title">Perbaharui Password</h5>
                            <p class="text-muted small">Gunakan minimal 8 karakter. Anda akan tetap login setelah password
                                diganti.</p>
                            <form action="{{ route('profilePassword.update', $user) }}" method="post" data-loading>
                                @csrf
                                @method('patch')
                                <div class="mb-3">
                                    <label class="small mb-1" for="current_password">Password Lama</label>
                                    <div class="input-group">
                                        <input class="form-control @error('current_password') is-invalid @enderror"
                                            id="current_password" name="current_password" type="password"
                                            placeholder="Password lama anda" autocomplete="current-password" />
                                        <button class="btn btn-outline-secondary" type="button"
                                            data-toggle-password="#current_password" aria-label="Tampilkan password">
                                            <i data-feather="eye"></i>
                                        </button>
                                        @error('current_password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="small mb-1" for="new_password">Password Baru</label>
                                    <div class="input-group">
                                        <input class="form-control @error('new_password') is-invalid @enderror"
                                            id="new_password" name="new_password" type="password"
                                            placeholder="Password baru" autocomplete="new-password"
                                            data-password-strength="#newPasswordStrength" />
                                        <button class="btn btn-outline-secondary" type="button"
                                            data-toggle-password="#new_password" aria-label="Tampilkan password">
                                            <i data-feather="eye"></i>
                                        </button>
                                        @error('new_password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="app-strength" id="newPasswordStrength">
                                        <div class="progress"><div class="progress-bar bg-danger" style="width: 0%;"></div></div>
                                        <span class="app-strength-label text-gray-500">Kosong</span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="small mb-1" for="new_password_confirmation">Konfirmasi Password Baru</label>
                                    <div class="input-group">
                                        <input class="form-control" id="new_password_confirmation"
                                            name="new_password_confirmation" type="password"
                                            placeholder="Ulangi password baru" autocomplete="new-password" />
                                        <button class="btn btn-outline-secondary" type="button"
                                            data-toggle-password="#new_password_confirmation" aria-label="Tampilkan konfirmasi password">
                                            <i data-feather="eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <button class="btn btn-primary" type="submit" data-loading-text="Memperbarui...">
                                    <i data-feather="shield" class="me-1"></i> Perbaharui Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4 shadow-sm">
                <div class="card-header fw-600"><i data-feather="user" class="me-1 text-primary"></i> Informasi Akun</div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <img class="img-fluid rounded-circle me-3 app-user-avatar" width="56" height="56"
                            src="{{ asset('assets/img/illustrations/profiles/profile-' . (($user->id % 6) + 1) . '.png') }}"
                            alt="Avatar {{ $user->name }}" />
                        <div class="min-w-0">
                            <div class="fw-600">{{ $user->name }}</div>
                            <div class="small text-gray-500 text-truncate">{{ $user->email }}</div>
                            <span class="badge rounded-pill bg-primary-soft text-primary mt-1">{{ $user->roleLabel() }}</span>
                        </div>
                    </div>
                    <dl class="mb-0 small">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <dt class="fw-normal text-gray-500 mb-0">Username</dt>
                            <dd class="mb-0 fw-600">{{ $user->username ?? '-' }}</dd>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <dt class="fw-normal text-gray-500 mb-0">Handphone</dt>
                            <dd class="mb-0 fw-600">{{ $user->phone }}</dd>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <dt class="fw-normal text-gray-500 mb-0">Jumlah Tunnel</dt>
                            <dd class="mb-0 fw-600">{{ $user->tunnels()->count() }}</dd>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <dt class="fw-normal text-gray-500 mb-0">Terdaftar</dt>
                            <dd class="mb-0 fw-600">{{ $user->created_at?->format('d M Y') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
            <div class="card shadow-sm border-start-lg border-start-warning">
                <div class="card-header fw-600"><i data-feather="shield" class="me-1 text-warning"></i> Keamanan</div>
                <div class="card-body small text-gray-600">
                    <p class="mb-2">Jangan bagikan password akun Anda kepada siapa pun. Tim kami tidak pernah meminta
                        password melalui chat atau email.</p>
                    <p class="mb-0">Gunakan password yang berbeda untuk setiap layanan dan aktifkan verifikasi email.</p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
