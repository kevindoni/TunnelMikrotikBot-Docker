<h5>Ketentuan Layanan</h5>
<ul>
    <li>Layanan tunnel VPN disediakan untuk kebutuhan koneksi jarak jauh ke perangkat MikroTik Anda.</li>
    <li>Biaya pembuatan tunnel mengikuti harga paket yang dipilih (mulai Rp. {{ formatRupiah(\App\Support\TunnelPackages::minPrice()) }} per tunnel) dengan masa aktif satu bulan.</li>
    <li>Perpanjangan tunnel dikenakan biaya sesuai paket tunnel masing-masing per bulan dan dipotong dari saldo akun. Perpanjangan otomatis dapat diaktifkan bila saldo mencukupi.</li>
    <li>Tunnel yang tidak diperpanjang akan dinonaktifkan setelah masa aktif berakhir dan tidak dihapus.</li>
</ul>
@if (! empty($packages))
    <h5>Daftar Paket</h5>
    <ul>
        @foreach ($packages as $package)
            <li>{{ $package['label'] }} (profil <code>{{ $package['profile'] }}</code>): Rp. {{ formatRupiah($package['resolved_price']) }} per bulan{{ trim($package['description'] . ($package['rate_limit'] !== '' ? ' (' . $package['rate_limit'] . ')' : '')) !== '' ? ' - ' . trim($package['description'] . ($package['rate_limit'] !== '' ? ' (' . $package['rate_limit'] . ')' : '')) : '' }}.</li>
        @endforeach
    </ul>
@endif
<h5>Tanggung Jawab Pengguna</h5>
<ul>
    <li>Pengguna bertanggung jawab menjaga kerahasiaan kredensial akun dan tunnel.</li>
    <li>Layanan tidak boleh digunakan untuk aktivitas yang melanggar hukum.</li>
</ul>
<h5>Pembayaran</h5>
<p>Topup saldo diproses melalui mitra pembayaran Tripay. Saldo yang sudah masuk dapat digunakan untuk membuat maupun memperpanjang tunnel.</p>
<p class="mb-0 small text-muted">Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>
