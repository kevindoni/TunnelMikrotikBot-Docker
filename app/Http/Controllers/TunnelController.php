<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Tunnel;
use App\Services\ActivityLogger;
use App\Services\RouterosService;
use App\Services\TunnelRenewalService;
use App\Support\Csv;
use App\Support\TunnelPackages;
use App\Support\TunnelProtocols;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class TunnelController extends Controller
{
    protected RouterosService $routerosService;

    public function __construct(RouterosService $routerosService)
    {
        $this->routerosService = $routerosService;
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->string('q')->trim()->toString();

        $tunnels = $this->filteredQuery($request)
            ->orderBy('username')
            ->paginate(10)
            ->withQueryString();

        $baseQuery = auth()->user()->tunnels();
        $summary = [
            'total' => (clone $baseQuery)->count(),
            'aktif' => (clone $baseQuery)->active()->count(),
            'expired' => (clone $baseQuery)->expired()->count(),
            'expiring' => (clone $baseQuery)->where('status', 'aktif')
                ->whereBetween('expired', [now(), now()->addDays(7)])
                ->count(),
        ];

        return view('tunnels.index', [
            'tunnels' => $tunnels,
            'summary' => $summary,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function export(Request $request)
    {
        $status = $request->query('status');
        $search = $request->string('q')->trim()->toString();

        $rows = $this->filteredQuery($request)->orderBy('username')->get();

        $filename = 'tunnels-' . now()->format('Ymd-His') . '.csv';
        $filters = array_filter(['status' => $status, 'q' => $search], fn ($value) => $value !== null && $value !== '');

        ActivityLogger::log(
            'export.tunnels',
            'Mengekspor ' . $rows->count() . ' data tunnel ke CSV.',
            [
                'category' => 'export',
                'meta' => $filters !== [] ? $filters : ['filter' => 'semua'],
            ]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            Csv::put($out, [
                'No', 'Username', 'Server', 'Paket', 'Protokol', 'URL', 'Remote API', 'Port API', 'Port Winbox', 'Port Web',
                'Status', 'Perpanjang Otomatis', 'Expired', 'Dibuat',
            ]);

            foreach ($rows as $index => $tunnel) {
                Csv::put($out, [
                    $index + 1,
                    $tunnel->username,
                    $tunnel->server,
                    $tunnel->profile,
                    $tunnel->protocolLabel(),
                    $tunnel->url,
                    $tunnel->api,
                    $tunnel->to_ports_api,
                    $tunnel->to_ports_winbox,
                    $tunnel->to_ports_web,
                    $tunnel->statusLabel(),
                    $tunnel->isAutoRenew() ? 'Ya' : 'Tidak',
                    $tunnel->expired?->format('Y-m-d H:i:s') ?? '-',
                    $tunnel->created_at?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function filteredQuery(Request $request)
    {
        $status = $request->query('status');
        $search = $request->string('q')->trim()->toString();

        return auth()->user()->tunnels()
            ->search($search)
            ->when($status === 'aktif', fn ($q) => $q->active())
            ->when($status === 'expired', fn ($q) => $q->expired())
            ->when($status === 'nonaktif', fn ($q) => $q->where('status', 'nonaktif')->where('expired', '>=', now()));
    }

    public function monitoring()
    {
        $tunnels = auth()->user()->tunnels()->orderBy('expired')->get();

        return view('tunnels.monitoring', [
            'tunnels' => $tunnels,
            'tunnelPrice' => Setting::tunnelPrice(),
        ]);
    }

    public function create()
    {
        $saldo = $this->currentSaldo();
        $packages = TunnelPackages::all();
        $prices = array_map(
            fn ($package) => TunnelPackages::priceForProfile($package['profile'] ?? null),
            $packages
        );

        return view('tunnels.create', [
            'saldo' => $saldo,
            'tunnelPrice' => Setting::tunnelPrice(),
            'minPrice' => $prices === [] ? Setting::tunnelPrice() : min($prices),
            'packages' => $packages,
            'servers' => config('tunnel.servers', []),
            'protocols' => TunnelProtocols::all(),
        ]);
    }

    public function store(Request $request)
    {
        $portapi = $this->allocatePort('api');
        $portwinbox = $this->allocatePort('winbox');
        $portweb = $this->allocatePort('web');

        $iptunnel = '10.10.0.' . rand(40, 253);
        $localaddress = '10.10.0.1';

        if (empty($request->username)) {
            throw ValidationException::withMessages([
                'username' => 'Username tidak boleh kosong. Silahkan isi username.',
                'password' => 'Password tidak boleh kosong.',
            ]);
        }

        $packageProfiles = array_map(fn ($package) => $package['profile'] ?? '', TunnelPackages::all());

        $request->validate([
            'username' => ['required', Rule::unique('tunnels', 'username')],
            'password' => ['nullable', 'required_unless:protocol,wireguard', 'min:6'],
            'server' => ['nullable', 'string'],
            'package' => ['nullable', 'string', Rule::in($packageProfiles)],
            'protocol' => ['nullable', 'string', Rule::in(TunnelProtocols::keys())],
            'auto_renew' => ['nullable', 'boolean'],
        ]);

        $package = TunnelPackages::find($request->input('package'))
            ?? TunnelPackages::default();
        $mainprofile = $package['profile'];
        $price = TunnelPackages::priceForProfile($mainprofile);

        $protocolKey = strtolower((string) ($request->input('protocol') ?: TunnelProtocols::defaultKey()));
        if (TunnelProtocols::find($protocolKey) === null) {
            $protocolKey = TunnelProtocols::defaultKey();
        }

        $wgKeypair = null;
        if ($protocolKey === 'wireguard') {
            try {
                $wgKeypair = TunnelProtocols::generateWireguardKeypair();
            } catch (Throwable $e) {
                report($e);

                return redirect()->route('tunnels.create')
                    ->with('status-error', 'Gagal membuat keypair WireGuard: ' . $e->getMessage());
            }
        }

        $server = null;
        foreach ((array) config('tunnel.servers', []) as $option) {
            if (($option['host'] ?? null) === $request->input('server')) {
                $server = $option;

                break;
            }
        }

        if ($server === null) {
            $server = config('tunnel.servers')[0] ?? [
                'label' => 'SG-1',
                'host' => 'sg1.mikrotikbot.com',
                'ip' => '103.186.32.12',
            ];
        }

        $serverHost = $server['host'];
        $serverIp = $server['ip'] ?? $serverHost;

        $autoRenew = $request->boolean('auto_renew');

        $saldo = $this->currentSaldo();

        if ($saldo < $price) {
            ActivityLogger::log('tunnel.create_failed', 'Percobaan membuat tunnel gagal karena saldo tidak mencukupi.', [
                'category' => 'tunnel',
                'meta' => ['username' => $request->username ?? '-', 'alasan' => 'saldo tidak cukup', 'saldo' => $saldo, 'biaya' => $price],
            ]);

            return redirect()->route('tunnels.create')
                ->with('status-error', 'Saldo tidak mencukupi untuk membuat tunnel baru. Biaya pembuatan tunnel Rp. ' . formatRupiah($price) . '.');
        }

        if (! $this->routerosService->connect()) {
            ActivityLogger::log('tunnel.create_failed', 'Percobaan membuat tunnel gagal karena RouterOS tidak dapat dihubungi.', [
                'category' => 'tunnel',
                'meta' => ['username' => $request->username ?? '-', 'alasan' => 'RouterOS tidak dapat dihubungi'],
            ]);

            return redirect()->route('tunnels.create')
                ->with('status-error', 'Server RouterOS sedang tidak dapat dihubungi. Tunnel belum dibuat.');
        }

        $name = $request->username;
        $pass = $request->password ?: \Illuminate\Support\Str::random(24);

        $tunnel = auth()->user()->tunnels()->create([
            'user_id' => auth()->id(),
            'username' => $name,
            'password' => $pass,
            'ip_server' => $serverIp,
            'server' => $serverHost,
            'profile' => $mainprofile,
            'protocol' => $protocolKey,
            'wg_private_key' => $wgKeypair['private'] ?? null,
            'wg_public_key' => $wgKeypair['public'] ?? null,
            'local_addrss' => $localaddress,
            'ip_tunnel' => $iptunnel,
            'url' => $serverHost,
            'api' => $portapi,
            'winbox' => $portwinbox,
            'to_ports_api' => '8728',
            'to_ports_winbox' => '8291',
            'to_ports_web' => '80',
            'web' => $portweb,
            'status' => 'aktif',
            'auto_renew' => $autoRenew,
            'expired' => now()->addMonthNoOverflow(),
        ]);

        $invoice = auth()->user()->invoices()->create([
            'total_amount' => -$price,
            'amount' => $price,
            'reference' => 'T' . time(),
            'merchant_ref' => 'TINV-' . time(),
            'description' => 'Order Layanan Tunnel',
            'status' => 'PAID',
            'method' => 'SALDO AKUN',
            'paid_at' => now(),
        ]);

        $secretCreated = false;
        $natPortsCreated = [];

        try {
            $serverPublicKey = $this->routerosService->addTunnel(
                $name,
                $pass,
                $localaddress,
                $iptunnel,
                $mainprofile,
                $protocolKey,
                $wgKeypair['public'] ?? null
            );
            $secretCreated = true;

            if ($protocolKey === 'wireguard' && is_string($serverPublicKey) && $serverPublicKey !== '') {
                $tunnel->update(['wg_server_public_key' => $serverPublicKey]);
            }

            $this->routerosService->addFirewallNatApi($name, $iptunnel, $portapi);
            $natPortsCreated[] = $portapi;

            $this->routerosService->addFirewallNatWinbox($name, $iptunnel, $portwinbox);
            $natPortsCreated[] = $portwinbox;

            $this->routerosService->addFirewallNatWeb($name, $iptunnel, $portweb);
            $natPortsCreated[] = $portweb;
        } catch (Throwable $e) {
            try {
                $this->routerosService->removeTunnelArtifacts($name, $natPortsCreated, $secretCreated, $protocolKey);
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }

            $tunnel->delete();
            $invoice->delete();

            report($e);

            ActivityLogger::log('tunnel.create_failed', 'Percobaan membuat tunnel gagal saat sinkronisasi RouterOS.', [
                'category' => 'tunnel',
                'meta' => [
                    'username' => $name,
                    'profile' => $mainprofile,
                    'protokol' => TunnelProtocols::label($protocolKey),
                    'alasan' => $e->getMessage(),
                ],
            ]);

            return redirect()->route('tunnels.create')
                ->with('status-error', 'Gagal membuat tunnel di RouterOS: ' . $e->getMessage() . ' Saldo tidak dipotong.');
        }

        ActivityLogger::log('tunnel.created', 'Membuat tunnel baru ' . $tunnel->username . '.', [
            'category' => 'tunnel',
            'subject' => $tunnel,
            'meta' => ['server' => $tunnel->server, 'paket' => $package['label'], 'protokol' => $tunnel->protocolLabel(), 'biaya' => 'Rp. ' . formatRupiah($price)],
        ]);

        return redirect()->route('tunnels.index')
            ->with('status', 'Tunnel berhasil dibuat.');
    }

    public function renew(Tunnel $tunnel, TunnelRenewalService $renewal)
    {
        $this->authorizeTunnel($tunnel);

        $result = $renewal->renew($tunnel->fresh('user'), 'manual');

        if (! $result['ok']) {
            return redirect()->route('tunnels.show', $tunnel->username)
                ->with('status-error', 'Saldo tidak mencukupi untuk memperpanjang tunnel. Biaya perpanjangan Rp. '
                    . formatRupiah($result['price']) . ', saldo saat ini Rp. ' . formatRupiah($result['saldo']) . '.');
        }

        return redirect()->route('tunnels.show', $tunnel->username)
            ->with('status', 'Tunnel berhasil diperpanjang hingga ' . $result['next_expired']->format('d M Y H:i')
                . '. Saldo dipotong Rp. ' . formatRupiah($result['price']) . '.');
    }

    public function toggleAutoRenew(Tunnel $tunnel)
    {
        $this->authorizeTunnel($tunnel);

        $enabled = ! $tunnel->isAutoRenew();
        $tunnel->update(['auto_renew' => $enabled]);

        ActivityLogger::log(
            'tunnel.auto_renew_toggled',
            ($enabled ? 'Mengaktifkan' : 'Menonaktifkan') . ' perpanjangan otomatis untuk tunnel ' . $tunnel->username . '.',
            [
                'category' => 'tunnel',
                'subject' => $tunnel,
                'meta' => ['username' => $tunnel->username, 'auto_renew' => $enabled ? 'ya' : 'tidak'],
            ]
        );

        return redirect()->route('tunnels.show', $tunnel->username)
            ->with('status', 'Perpanjangan otomatis ' . ($enabled ? 'diaktifkan' : 'dinonaktifkan') . ' untuk tunnel ini.');
    }

    public function show(Tunnel $tunnel)
    {
        $this->authorizeTunnel($tunnel);

        return view('tunnels.details', [
            'tunnel' => $tunnel,
            'tunnelPrice' => TunnelPackages::priceForProfile($tunnel->profile),
        ]);
    }

    public function update(Request $request, Tunnel $tunnel)
    {
        $this->authorizeTunnel($tunnel);

        $isWireguard = $tunnel->protocolKey() === 'wireguard';

        $request->validate([
            'password' => $isWireguard ? ['nullable', 'string'] : ['required', 'min:6'],
            'web' => ['nullable', 'integer', 'between:1,65535'],
            'api' => ['nullable', 'integer', 'between:1,65535'],
            'winbox' => ['nullable', 'integer', 'between:1,65535'],
        ]);

        $updates = [
            'to_ports_web' => $request->input('web', $tunnel->to_ports_web),
            'to_ports_api' => $request->input('api', $tunnel->to_ports_api),
            'to_ports_winbox' => $request->input('winbox', $tunnel->to_ports_winbox),
            'status' => $request->has('status') ? $request->status : $tunnel->status,
        ];

        if (! $isWireguard && $request->filled('password')) {
            $updates['password'] = $request->password;
        }

        $tunnel->update($updates);

        if (! $this->routerosService->connect()) {
            ActivityLogger::log('tunnel.updated', 'Memperbarui data tunnel ' . $tunnel->username . ' (sinkronisasi RouterOS gagal).', [
                'category' => 'tunnel',
                'subject' => $tunnel,
                'meta' => ['status' => $tunnel->status, 'routeros' => 'tidak terhubung'],
            ]);

            return redirect()->route('tunnels.show', $tunnel)
                ->with('status-error', 'Data tunnel tersimpan di aplikasi, namun RouterOS tidak dapat dihubungi untuk sinkronisasi.');
        }

        $username = $tunnel->username;

        // API port (berlaku untuk semua protokol, termasuk WireGuard).
        $this->syncNatToPort($tunnel->api, $request->input('api', $tunnel->to_ports_api));
        // Winbox port
        $this->syncNatToPort($tunnel->winbox, $request->input('winbox', $tunnel->to_ports_winbox));
        // Web port
        $this->syncNatToPort($tunnel->web, $request->input('web', $tunnel->to_ports_web));

        if (! $isWireguard && $request->filled('password')) {
            $password = $request->password;

            $tunnelUsers = $this->routerosService->client()
                ->query((new \RouterOS\Query('/ppp/secret/print'))->where('name', $username))
                ->read();

            foreach ($tunnelUsers as $tu) {
                if (isset($tu['.id'])) {
                    $update = (new \RouterOS\Query('/ppp/secret/set'))
                        ->where('name', $username)
                        ->equal('.id', $tu['.id'])
                        ->equal('password', $password);
                    $this->routerosService->client()->query($update)->read();
                }
            }
        }

        ActivityLogger::log('tunnel.updated', 'Memperbarui data tunnel ' . $tunnel->username . '.', [
            'category' => 'tunnel',
            'subject' => $tunnel,
            'meta' => ['status' => $tunnel->status, 'protokol' => $tunnel->protocolLabel()],
        ]);

        return redirect()->route('tunnels.show', $tunnel)
            ->with('status', 'Data tunnel berhasil diperbarui.');
    }

    protected function syncNatToPort($dstPort, $toPort): void
    {
        if (! $dstPort || ! $toPort) {
            return;
        }

        $rules = $this->routerosService->client()
            ->query((new \RouterOS\Query('/ip/firewall/nat/print'))->where('dst-port', $dstPort))
            ->read();

        foreach ((array) $rules as $rule) {
            if (is_array($rule) && isset($rule['.id'])) {
                $update = (new \RouterOS\Query('/ip/firewall/nat/set'))
                    ->equal('.id', $rule['.id'])
                    ->equal('to-ports', $toPort);
                $this->routerosService->client()->query($update)->read();
            }
        }
    }

    public function destroy(Tunnel $tunnel)
    {
        $this->authorizeTunnel($tunnel);

        $username = $tunnel->username;

        if ($this->routerosService->connect()) {
            $this->routerosService->removeTunnelArtifacts(
                $username,
                array_filter([$tunnel->api, $tunnel->winbox, $tunnel->web]),
                true,
                $tunnel->protocolKey()
            );
        }

        $tunnel->delete();

        ActivityLogger::log('tunnel.deleted', 'Menghapus tunnel ' . $username . '.', [
            'category' => 'tunnel',
            'subject' => $tunnel,
            'meta' => ['username' => $username, 'protokol' => $tunnel->protocolLabel()],
        ]);

        return redirect()->route('tunnels.index')
            ->with('status', 'Tunnel anda berhasil dihapus.');
    }

    protected function allocatePort(string $type): string
    {
        $reservedPorts = TunnelProtocols::reservedPorts();

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $port = generatePort(4, $type);

            if (in_array((int) $port, $reservedPorts, true)) {
                continue;
            }

            if (! Tunnel::query()->where($type, $port)->exists()) {
                return $port;
            }
        }

        throw ValidationException::withMessages([
            'username' => 'Tidak dapat mengalokasikan port tunnel yang unik. Silakan coba lagi.',
        ]);
    }

    protected function authorizeTunnel(Tunnel $tunnel): void
    {
        abort_unless((int) $tunnel->user_id === (int) auth()->id(), 403, 'Anda tidak memiliki akses ke tunnel ini.');
    }

    protected function currentSaldo(): float
    {
        $debit = auth()->user()->invoices()->where('total_amount', '>=', 0)->sum('total_amount');
        $credit = auth()->user()->invoices()->where('total_amount', '<', 0)->sum('total_amount');

        return (float) ($debit + $credit);
    }
}
