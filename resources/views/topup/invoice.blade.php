<x-app-layout :title="'Invoice ' . $invoice->reference" icon="file-text">
    <x-slot name="header">
        <x-page-header :title="'Invoice ' . $invoice->reference" icon="file-text"
            :subtitle="$invoice->descriptionLabel() . ' · ' . $invoice->created_at->format('d M Y H:i')"
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Riwayat Transaksi', 'url' => route('topup.history')], ['label' => 'Detail Invoice', 'url' => null]]">
            <x-slot name="actions">
                <a class="btn btn-light text-primary" href="{{ route('topup.history') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Riwayat Transaksi
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-600"><i data-feather="file-text" class="me-1 text-primary"></i> Rincian Tagihan</span>
                    <div class="d-flex align-items-center gap-1">
                        @if ($invoice->isTopup())
                            <span class="badge bg-info-soft text-info">Topup</span>
                        @elseif ($invoice->isRenewal())
                            <span class="badge bg-info-soft text-info">Perpanjangan</span>
                        @else
                            <span class="badge bg-light text-gray-600">Tunnel</span>
                        @endif
                        <span class="badge rounded-pill {{ $invoice->statusBadgeClass() }}">{{ strtolower($invoice->status) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <div class="small text-gray-500">No. Invoice</div>
                            <div class="fw-600">{{ $invoice->merchant_ref ?? $invoice->reference }}</div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <div class="small text-gray-500">Referensi</div>
                            <div class="fw-600">{{ $invoice->reference }}</div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <div class="small text-gray-500">Pembayaran</div>
                            <div class="fw-600">{{ $invoice->method ?? '-' }}</div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <div class="small text-gray-500">Tanggal</div>
                            <div class="fw-600">{{ $invoice->created_at->format('d F Y H:i') }}</div>
                        </div>
                        @if ($invoice->paid_at)
                            <div class="col-sm-6 mb-3">
                                <div class="small text-gray-500">Dibayar Pada</div>
                                <div class="fw-600">{{ $invoice->paid_at->format('d F Y H:i') }}</div>
                            </div>
                        @endif
                        <div class="col-sm-6 mb-3">
                            <div class="small text-gray-500">Deskripsi</div>
                            <div class="fw-600">{{ $invoice->descriptionLabel() }}</div>
                        </div>
                    </div>
                    <div class="table-responsive mt-2">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width:8%;">No.</th>
                                    <th>Keterangan</th>
                                    <th class="text-end">Jumlah (Rp.)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (is_object($pay) && ! empty($pay->order_items))
                                    @foreach ($pay->order_items as $item)
                                        <tr>
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td>{{ $item->name }} &times; {{ $item->quantity }}</td>
                                            <td class="text-end">{{ formatRupiah($item->price * ($item->quantity ?? 1)) }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td class="text-center">1</td>
                                        <td>{{ $invoice->descriptionLabel() }}</td>
                                        <td class="text-end">{{ formatRupiah(abs($invoice->amount)) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="2" class="text-end">Total</th>
                                    <th class="text-end">Rp. {{ formatRupiah(abs($invoice->total_amount ?? $invoice->amount)) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-4">
            @if (is_object($pay))
                <div class="card mb-4 shadow-sm">
                    <div class="card-header fw-600"><i data-feather="credit-card" class="me-1 text-primary"></i> Pembayaran</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="small text-gray-500 mb-1">Status Pembayaran</div>
                            <span class="badge rounded-pill {{ strtoupper((string) $pay->status) === 'PAID' ? 'bg-success-soft text-success' : 'bg-warning-soft text-warning' }}">
                                {{ strtolower($pay->status) }}
                            </span>
                        </div>
                        @if (! empty($pay->expired_time))
                            <div class="mb-3">
                                <div class="small text-gray-500 mb-1">Batas Pembayaran</div>
                                <div class="fw-600">{{ date('d F Y H:i', $pay->expired_time) }}</div>
                            </div>
                        @endif
                        @if (! empty($pay->pay_code))
                            <div class="mb-3">
                                <label class="small text-gray-500" for="payCode">Kode Pembayaran</label>
                                <div class="input-group input-group-sm">
                                    <input class="form-control font-monospace" id="payCode" value="{{ $pay->pay_code }}" readonly />
                                    <button class="btn btn-outline-secondary" type="button" title="Copy kode"
                                        aria-label="Copy kode pembayaran" data-copy-value="{{ $pay->pay_code }}">
                                        <i data-feather="copy"></i>
                                    </button>
                                </div>
                            </div>
                        @endif
                        @if (! empty($pay->payment_method))
                            <div class="mb-3">
                                <div class="small text-gray-500 mb-1">Metode</div>
                                <div class="fw-600">{{ $pay->payment_method }}</div>
                            </div>
                        @endif
                        @if (! empty($pay->checkout_url))
                            <a href="{{ $pay->checkout_url }}" target="_blank" rel="noopener noreferrer"
                                class="btn btn-primary w-100">
                                <i data-feather="external-link" class="me-1"></i> Bayar Sekarang
                            </a>
                        @endif
                    </div>
                </div>
                @if (! empty($pay->instructions))
                    <div class="card shadow-sm">
                        <div class="card-header fw-600"><i data-feather="info" class="me-1 text-primary"></i> Petunjuk Pembayaran</div>
                        <div class="card-body">
                            @foreach ($pay->instructions as $instruction)
                                <div class="mb-3">
                                    <div class="fw-600 small mb-1">{{ $instruction->title }}</div>
                                    <ol class="small ps-3 mb-0">
                                        @foreach ($instruction->steps as $step)
                                            <li class="mb-1">{!! $step !!}</li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <div class="card shadow-sm">
                    <div class="card-header fw-600"><i data-feather="info" class="me-1 text-primary"></i> Informasi</div>
                    <div class="card-body small text-gray-600">
                        @if ($invoice->isPaid())
                            <p class="mb-0">Pembayaran invoice ini sudah diterima. Saldo atau layanan Anda telah diperbarui.</p>
                        @elseif ($invoice->isUnpaid())
                            <p class="mb-0">
                                Detail pembayaran online belum tersedia karena kanal pembayaran Tripay belum dikonfigurasi.
                                Hubungi admin jika Anda sudah melakukan pembayaran.
                            </p>
                        @else
                            <p class="mb-0">Status invoice: <strong>{{ $invoice->status }}</strong>.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
