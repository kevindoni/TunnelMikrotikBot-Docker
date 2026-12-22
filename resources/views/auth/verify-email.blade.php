<x-guest-layout title="Verifikasi Email">
    <div class="col-xl-5 col-lg-6 col-md-8 col-sm-11">
        <div class="card shadow-lg border-0 app-auth-card">
            <div class="card-header">
                <span class="app-auth-icon"><i data-feather="mail"></i></span>
                <h3 class="fw-light mb-1">Verifikasi Email</h3>
                <p class="small text-gray-500 mb-0">Satu langkah lagi untuk mengaktifkan fitur akun Anda.</p>
            </div>
            <div class="card-body">
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <p class="small text-gray-600 text-center mb-4">
                    Kami telah mengirim tautan verifikasi ke email yang Anda daftarkan. Jika belum menerima email,
                    periksa folder spam atau kirim ulang melalui tombol di bawah.
                </p>
                <form method="POST" action="{{ route('verification.send') }}" data-loading>
                    @csrf
                    <button class="btn btn-primary w-100" type="submit" data-loading-text="Mengirim...">
                        <i data-feather="send" class="me-1"></i> Kirim Ulang Email Verifikasi
                    </button>
                </form>
            </div>
            <div class="card-footer">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-link btn-sm text-gray-600 p-0" type="submit">
                        <i data-feather="log-out" class="me-1"></i> Keluar dari akun
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
