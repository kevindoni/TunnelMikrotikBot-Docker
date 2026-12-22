<x-app-layout title="Status RouterOS" icon="cpu">
    <x-slot name="header">
        <x-page-header title="Status RouterOS" icon="cpu"
            subtitle="Pemeriksaan read-only identitas dan resource RouterOS. Koneksi hanya dibuka saat Anda menekan tombol periksa."
            :breadcrumbs="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Administrasi', 'url' => route('admin.dashboard')], ['label' => 'Status RouterOS', 'url' => null]]">
            <x-slot name="actions">
                <form action="{{ route('admin.routeros.check') }}" method="POST" data-loading class="d-inline">
                    @csrf
                    <button class="btn btn-light text-primary" type="submit" data-loading-text="Memeriksa..."
                        @if ($cooldownSeconds > 0) disabled data-routeros-cooldown="{{ $cooldownSeconds }}" @endif>
                        <i data-feather="refresh-cw" class="me-1"></i>
                        <span data-routeros-label>{{ $cooldownSeconds > 0 ? 'Tunggu ' . $cooldownSeconds . ' detik' : 'Periksa Sekarang' }}</span>
                    </button>
                </form>
                <a class="btn btn-primary" href="{{ route('admin.dashboard') }}">
                    <i data-feather="arrow-left" class="me-1"></i> Dashboard Admin
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $ok = is_array($status) && ! empty($status['ok']);
        $hasStatus = is_array($status);
        $resource = $ok ? ($status['resource'] ?? []) : [];
        $cpuLoad = $resource['cpu_load'] ?? null;
        $memoryUsed = $resource['memory_used_percent'] ?? null;
        $hddUsed = $resource['hdd_used_percent'] ?? null;
    @endphp

    <div class="row">
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg {{ $ok ? 'border-start-success' : ($hasStatus ? 'border-start-danger' : 'border-start-secondary') }} shadow-sm lift-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="min-w-0">
                            <div class="{{ $ok ? 'text-success' : ($hasStatus ? 'text-danger' : 'text-gray-600') }} small fw-600 text-uppercase letter-spacing mb-1">Status Koneksi</div>
                            <div class="h4 mb-0">{{ $ok ? 'Terhubung' : ($hasStatus ? 'Tidak Terhubung' : 'Belum Diperiksa') }}</div>
                            <div class="text-gray-500 small mt-1">
                                @if ($hasStatus)
                                    {{ $status['checked_at'] }}
                                @else
                                    Tekan "Periksa Sekarang" untuk mencoba koneksi
                                @endif
                            </div>
                        </div>
                        <div class="icon-stack {{ $ok ? 'bg-success-soft text-success' : ($hasStatus ? 'bg-danger-soft text-danger' : 'bg-light text-gray-600') }}">
                            <i data-feather="{{ $ok ? 'wifi' : ($hasStatus ? 'wifi-off' : 'cloud') }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-primary shadow-sm lift-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="min-w-0">
                            <div class="text-primary small fw-600 text-uppercase letter-spacing mb-1">Identitas Router</div>
                            <div class="h4 mb-0 text-truncate">{{ $ok ? ($status['identity'] ?? '-') : '-' }}</div>
                            <div class="text-gray-500 small mt-1">{{ $ok && ! empty($resource['version']) ? 'RouterOS ' . $resource['version'] : 'Nama sistem RouterOS' }}</div>
                        </div>
                        <div class="icon-stack bg-primary-soft text-primary"><i data-feather="tag"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-info shadow-sm lift-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="min-w-0">
                            <div class="text-info small fw-600 text-uppercase letter-spacing mb-1">Uptime</div>
                            <div class="h4 mb-0 text-truncate">{{ $ok ? ($resource['uptime'] ?? '-') : '-' }}</div>
                            <div class="text-gray-500 small mt-1">{{ $ok && ! empty($resource['board']) ? $resource['board'] : 'Lama router menyala' }}</div>
                        </div>
                        <div class="icon-stack bg-info-soft text-info"><i data-feather="clock"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3 mb-4">
            <div class="card h-100 border-start-lg border-start-warning shadow-sm lift-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="min-w-0">
                            <div class="text-warning small fw-600 text-uppercase letter-spacing mb-1">Durasi Pemeriksaan</div>
                            <div class="h4 mb-0">{{ $hasStatus ? $status['duration_ms'] . ' ms' : '-' }}</div>
                            <div class="text-gray-500 small mt-1">Dua perintah print read-only</div>
                        </div>
                        <div class="icon-stack bg-warning-soft text-warning"><i data-feather="zap"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($hasStatus && ! $ok)
        <x-alert type="danger" icon="alert-triangle" title="Gagal menghubungi RouterOS" class="shadow-sm mb-4">
            {{ $status['error'] ?? 'Terjadi kesalahan saat menghubungi RouterOS.' }}
        </x-alert>
    @endif

    <x-alert type="info" icon="shield" title="Mode read-only" class="shadow-sm mb-4">
        Halaman ini hanya menjalankan perintah <code>/system/identity/print</code> dan <code>/system/resource/print</code>.
        Tidak ada konfigurasi tunnel, firewall, atau akun yang diubah. Password RouterOS tidak pernah ditampilkan.
    </x-alert>

    <div class="row">
        <div class="col-xl-7 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header fw-600"><i data-feather="cpu" class="me-1 text-primary"></i> Informasi Sistem</div>
                <div class="card-body">
                    @if ($ok)
                        <div class="row">
                            <div class="col-md-6">
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Identity</div><div class="app-detail-value">{{ $resource['identity'] ?? $status['identity'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Versi RouterOS</div><div class="app-detail-value">{{ $resource['version'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Board</div><div class="app-detail-value">{{ $resource['board'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Arsitektur</div><div class="app-detail-value">{{ $resource['architecture'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Platform</div><div class="app-detail-value">{{ $resource['platform'] ?? '-' }}</div></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">CPU</div><div class="app-detail-value">{{ $resource['cpu'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Jumlah Core</div><div class="app-detail-value">{{ $resource['cpu_count'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Frekuensi CPU</div><div class="app-detail-value">{{ $resource['cpu_frequency'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Uptime</div><div class="app-detail-value">{{ $resource['uptime'] ?? '-' }}</div></div>
                                </div>
                                <div class="app-detail-row">
                                    <div><div class="app-detail-label">Build Time</div><div class="app-detail-value">{{ $resource['build_time'] ?? '-' }}</div></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <x-empty-state icon="cpu"
                            :title="$hasStatus ? 'Data sistem tidak tersedia' : 'Belum ada hasil pemeriksaan'"
                            :text="$hasStatus ? 'Perbaiki koneksi RouterOS lalu periksa ulang untuk melihat identitas dan resource.' : 'Klik tombol Periksa Sekarang di bagian atas untuk membaca identitas dan resource RouterOS.'" />
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-5 mb-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header fw-600"><i data-feather="activity" class="me-1 text-primary"></i> Penggunaan Resource</div>
                <div class="card-body">
                    @if ($ok)
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-600"><i data-feather="cpu" class="app-icon-xs me-1 text-primary"></i> Beban CPU</span>
                                <span class="small fw-600 {{ $cpuLoad !== null && $cpuLoad >= 80 ? 'text-danger' : 'text-gray-700' }}">{{ $cpuLoad !== null ? $cpuLoad . '%' : '-' }}</span>
                            </div>
                            <div class="progress app-progress" role="progressbar" aria-label="Beban CPU"
                                aria-valuenow="{{ $cpuLoad ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar {{ $cpuLoad !== null && $cpuLoad >= 80 ? 'bg-danger' : ($cpuLoad !== null && $cpuLoad >= 60 ? 'bg-warning' : 'bg-success') }}"
                                    style="width: {{ $cpuLoad ?? 0 }}%"></div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-600"><i data-feather="package" class="app-icon-xs me-1 text-primary"></i> Memori (RAM)</span>
                                <span class="small fw-600 {{ $memoryUsed !== null && $memoryUsed >= 85 ? 'text-danger' : 'text-gray-700' }}">{{ $memoryUsed !== null ? $memoryUsed . '%' : '-' }}</span>
                            </div>
                            <div class="progress app-progress" role="progressbar" aria-label="Penggunaan memori"
                                aria-valuenow="{{ $memoryUsed ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar {{ $memoryUsed !== null && $memoryUsed >= 85 ? 'bg-danger' : ($memoryUsed !== null && $memoryUsed >= 70 ? 'bg-warning' : 'bg-primary') }}"
                                    style="width: {{ $memoryUsed ?? 0 }}%"></div>
                            </div>
                            <div class="small text-gray-500 mt-1">
                                Total: {{ $resource['memory_total'] ?? '-' }} · Tersisa: {{ $resource['memory_free'] ?? '-' }}
                            </div>
                        </div>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-600"><i data-feather="hard-drive" class="app-icon-xs me-1 text-primary"></i> Penyimpanan (Disk)</span>
                                <span class="small fw-600 {{ $hddUsed !== null && $hddUsed >= 90 ? 'text-danger' : 'text-gray-700' }}">{{ $hddUsed !== null ? $hddUsed . '%' : '-' }}</span>
                            </div>
                            <div class="progress app-progress" role="progressbar" aria-label="Penggunaan penyimpanan"
                                aria-valuenow="{{ $hddUsed ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar {{ $hddUsed !== null && $hddUsed >= 90 ? 'bg-danger' : ($hddUsed !== null && $hddUsed >= 75 ? 'bg-warning' : 'bg-info') }}"
                                    style="width: {{ $hddUsed ?? 0 }}%"></div>
                            </div>
                            <div class="small text-gray-500 mt-1">
                                Total: {{ $resource['hdd_total'] ?? '-' }} · Tersisa: {{ $resource['hdd_free'] ?? '-' }}
                            </div>
                        </div>
                    @else
                        <x-empty-state icon="activity" title="Belum ada data resource" compact
                            text="Beban CPU, memori, dan penyimpanan akan tampil setelah pemeriksaan berhasil." />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow-sm">
        <div class="card-header fw-600"><i data-feather="sliders" class="me-1 text-primary"></i> Target Koneksi (dari .env)</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="app-detail-label">Host API</div>
                    <div class="app-detail-value"><code>{{ $target['host'] ?: '-' }}</code></div>
                </div>
                <div class="col-md-4">
                    <div class="app-detail-label">Port API</div>
                    <div class="app-detail-value"><code>{{ $target['port'] }}</code></div>
                </div>
                <div class="col-md-4">
                    <div class="app-detail-label">User API</div>
                    <div class="app-detail-value"><code>{{ $target['user'] ?: '-' }}</code></div>
                </div>
            </div>
            <div class="small text-gray-500 mt-3">
                Koneksi memakai timeout pendek dan dibatasi laju agar tidak membebani router. Hasil pemeriksaan disimpan sementara di cache aplikasi.
            </div>
        </div>
    </div>

    @push('script')
        <script>
            (function () {
                var button = document.querySelector('[data-routeros-cooldown]');
                if (!button) {
                    return;
                }
                var label = button.querySelector('[data-routeros-label]');
                var remaining = parseInt(button.getAttribute('data-routeros-cooldown'), 10) || 0;
                if (remaining <= 0) {
                    return;
                }
                var timer = window.setInterval(function () {
                    remaining -= 1;
                    if (remaining <= 0) {
                        window.clearInterval(timer);
                        button.disabled = false;
                        button.removeAttribute('data-routeros-cooldown');
                        if (label) { label.textContent = 'Periksa Sekarang'; }
                        return;
                    }
                    if (label) { label.textContent = 'Tunggu ' + remaining + ' detik'; }
                }, 1000);
            })();
        </script>
    @endpush
</x-app-layout>
