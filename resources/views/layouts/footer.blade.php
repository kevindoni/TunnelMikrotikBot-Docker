@if ($modal)
    @auth
        <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="logoutModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title d-flex align-items-center" id="logoutModalLabel">
                            <span class="icon-stack bg-danger-soft text-danger me-2">
                                <i data-feather="log-out"></i>
                            </span>
                            Keluar dari akun?
                        </h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0 small text-gray-600">
                            Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk mengakses dashboard.
                            Perubahan yang sudah tersimpan tetap aman.
                        </p>
                    </div>
                    <form action="{{ route('logout') }}" method="post">
                        <div class="modal-footer border-top">
                            @csrf
                            <button class="btn btn-sm btn-light" type="button" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-sm btn-danger" type="submit">
                                <i data-feather="log-out" class="me-1"></i> Keluar Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endauth
@endif

<footer class="footer-admin mt-auto {{ $dark ? 'footer-dark' : 'footer-light' }}">
    <div class="container-xl px-4">
        <div class="row align-items-center">
            <div class="col-md-6 small">
                Copyright &copy; {{ config('app.name') }} {{ date('Y') }} &middot; Panel Tunnel VPN MikroTik
            </div>
            <div class="col-md-6 text-md-end small">
                <a href="{{ route('pages.privacy') }}">Kebijakan Privasi</a>
                &middot;
                <a href="{{ route('pages.terms') }}">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </div>
</footer>
