<h5>Ketentuan Layanan</h5>
<ul>
    <li>Layanan tunnel VPN disediakan untuk kebutuhan koneksi jarak jauh ke perangkat MikroTik Anda.</li>
    <li>Biaya pembuatan tunnel sebesar Rp. {{ formatRupiah(\App\Models\Setting::tunnelPrice()) }} per tunnel dengan masa aktif satu bulan.</li>
    <li>Perpanjangan tunnel dikenakan biaya Rp. {{ formatRupiah(\App\Models\Setting::tunnelPrice()) }} per bulan dan dipotong dari saldo akun. Perpanjangan otomatis dapat diaktifkan bila saldo mencukupi.</li>
    <li>Tunnel yang tidak diperpanjang akan dinonaktifkan setelah masa aktif berakhir dan tidak dihapus.</li>
</ul>
<h5>Tanggung Jawab Pengguna</h5>
<ul>
    <li>Pengguna bertanggung jawab menjaga kerahasiaan kredensial akun dan tunnel.</li>
    <li>Layanan tidak boleh digunakan untuk aktivitas yang melanggar hukum.</li>
</ul>
<h5>Pembayaran</h5>
<p>Topup saldo diproses melalui mitra pembayaran Tripay. Saldo yang sudah masuk dapat digunakan untuk membuat maupun memperpanjang tunnel.</p>
<p class="mb-0 small text-muted">Terakhir diperbarui: {{ now()->translatedFormat('d F Y') }}</p>
