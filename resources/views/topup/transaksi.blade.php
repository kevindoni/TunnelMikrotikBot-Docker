<x-app-layout title="Topup Saldo" icon="credit-card">
    <x-slot name="header">
        <x-page-header title="Topup Saldo" icon="credit-card"
            subtitle="Isi saldo untuk membuat dan memperpanjang layanan tunnel."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Riwayat Transaksi', 'url' => route('topup.history')], ['label' => 'Topup Saldo', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('topup.history') }}">
                    <i data-feather="list" class="me-1"></i> Riwayat Transaksi
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card bg-primary text-white app-stat-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="min-w-0">
                            <div class="text-white-75 small fw-600 text-uppercase letter-spacing mb-1">Total Saldo</div>
                            <div class="app-stat-value fw-bold">Rp. {{ $saldo }}</div>
                            <div class="text-white-75 small mt-1">Saldo dapat digunakan untuk membuat tunnel baru dan memperpanjang tunnel.</div>
                        </div>
                        <div class="icon-stack app-icon-glass"><i data-feather="credit-card"></i></div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between small">
                    <a class="text-white fw-600 stretched-link" href="{{ route('topup.history') }}">Lihat riwayat transaksi</a>
                    <i data-feather="arrow-right" class="text-white"></i>
                </div>
            </div>
        </div>

        <div class="col-lg-8 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header fw-600"><i data-feather="credit-card" class="me-1 text-primary"></i> Form Topup Saldo</div>
                <div class="card-body">
                    <form action="{{ route('topup.store') }}" method="post" data-loading>
                        @csrf
                        <div class="row gx-3">
                            <div class="col-md-5 mb-3">
                                <label class="small mb-1" for="amount">Jumlah Topup</label>
                                <select name="amount" class="form-select @error('amount') is-invalid @enderror" id="amount" required>
                                    <option value="" disabled {{ old('amount') ? '' : 'selected' }}>Pilih nominal</option>
                                    @foreach ([10000, 15000, 20000, 25000, 30000, 35000, 40000, 45000, 50000, 100000] as $nominal)
                                        <option value="{{ $nominal }}" {{ (string) old('amount') === (string) $nominal ? 'selected' : '' }}>
                                            Rp. {{ formatRupiah($nominal) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-7 mb-3">
                                <label class="small mb-1" for="method">Metode Pembayaran</label>
                                @if (count($payments) > 0)
                                    <select name="method" class="form-select @error('method') is-invalid @enderror" id="method" required>
                                        <option value="" disabled {{ old('method') ? '' : 'selected' }}>Pilih metode pembayaran</option>
                                        @foreach ($payments as $payment)
                                            <option value="{{ $payment->code }}" {{ old('method') === $payment->code ? 'selected' : '' }}>
                                                {{ $payment->name }}@if (! empty($payment->group)) ({{ $payment->group }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <select name="method" class="form-select @error('method') is-invalid @enderror" id="method" disabled>
                                        <option selected>Metode pembayaran belum tersedia</option>
                                    </select>
                                @endif
                                @error('method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        @if (count($payments) === 0)
                            <x-alert type="warning" icon="alert-triangle" class="small mb-3">
                                Kanal pembayaran Tripay belum dikonfigurasi. Lengkapi kredensial Tripay di
                                <code>.env</code> agar topup dapat dibuat.
                            </x-alert>
                        @endif

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button class="btn btn-primary" type="submit" data-loading-text="Membuat tagihan..."
                                {{ count($payments) === 0 ? 'disabled' : '' }}>
                                <i data-feather="send" class="me-1"></i> Buat Tagihan Topup
                            </button>
                            <a class="btn btn-light" href="{{ route('dashboard') }}">Batal</a>
                        </div>
                    </form>
                </div>
                <div class="card-footer small text-gray-500">
                    <i data-feather="info" class="me-1"></i>
                    Minimal topup Rp. 10.000. Tagihan berlaku 24 jam dan status diperbarui otomatis via callback Tripay.
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span class="fw-600"><i data-feather="clock" class="me-1 text-primary"></i> Riwayat Topup Terbaru</span>
            <a class="small fw-600" href="{{ route('topup.history') }}">Semua transaksi</a>
        </div>
        <div class="card-body p-0">
            @if ($invoices->isEmpty())
                <x-empty-state icon="credit-card" title="Belum ada topup"
                    text="Transaksi topup saldo yang Anda buat akan muncul di sini.">
                    <a class="btn btn-sm btn-light text-primary" href="{{ route('topup.history') }}">Lihat semua transaksi</a>
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table table-hover app-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>No Invoice</th>
                                <th>Tanggal</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td class="small text-gray-500">{{ $loop->iteration }}</td>
                                    <td class="small fw-600">{{ $invoice->merchant_ref ?? $invoice->reference }}</td>
                                    <td class="small">{{ $invoice->created_at->format('d M Y H:i') }}</td>
                                    <td class="small fw-600">Rp. {{ formatRupiah(abs($invoice->amount)) }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $invoice->statusBadgeClass() }}">
                                            {{ strtolower($invoice->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-icon btn-transparent-dark" title="Detail invoice"
                                            aria-label="Detail invoice {{ $invoice->reference }}"
                                            href="{{ route('topup.show', $invoice->reference) }}">
                                            <i data-feather="external-link"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
