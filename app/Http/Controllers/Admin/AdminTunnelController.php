<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tunnel;
use App\Services\ActivityLogger;
use App\Support\Csv;
use Illuminate\Http\Request;

class AdminTunnelController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $tunnels = $this->filteredQuery($request)
            ->with('user')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => Tunnel::count(),
            'aktif' => Tunnel::active()->count(),
            'expired' => Tunnel::expired()->count(),
            'nonaktif' => Tunnel::where('status', 'nonaktif')->where('expired', '>=', now())->count(),
            'expiring' => Tunnel::where('status', 'aktif')
                ->whereBetween('expired', [now(), now()->addDays(7)])
                ->count(),
        ];

        return view('admin.tunnels.index', [
            'tunnels' => $tunnels,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function export(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $rows = $this->filteredQuery($request)->with('user')->latest()->get();

        $filename = 'semua-tunnel-' . now()->format('Ymd-His') . '.csv';
        $filters = array_filter(['status' => $status, 'q' => $search], fn ($value) => $value !== null && $value !== '');

        ActivityLogger::log(
            'export.admin_tunnels',
            'Mengekspor ' . $rows->count() . ' data tunnel (admin) ke CSV.',
            [
                'category' => 'export',
                'meta' => $filters !== [] ? $filters : ['filter' => 'semua'],
            ]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            Csv::put($out, [
                'No', 'Username', 'Pemilik', 'Email', 'Server', 'Paket', 'Protokol', 'URL', 'Remote API', 'Port API', 'Port Winbox',
                'Port Web', 'Status', 'Perpanjang Otomatis', 'Expired', 'Dibuat',
            ]);

            foreach ($rows as $index => $item) {
                Csv::put($out, [
                    $index + 1,
                    $item->username,
                    $item->user->name ?? '-',
                    $item->user->email ?? '-',
                    $item->server,
                    $item->profile,
                    $item->protocolLabel(),
                    $item->url,
                    $item->api,
                    $item->to_ports_api,
                    $item->to_ports_winbox,
                    $item->to_ports_web,
                    $item->statusLabel(),
                    $item->isAutoRenew() ? 'Ya' : 'Tidak',
                    $item->expired?->format('Y-m-d H:i:s') ?? '-',
                    $item->created_at?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function filteredQuery(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        return Tunnel::query()
            ->search($search)
            ->when($status === 'aktif', fn ($q) => $q->active())
            ->when($status === 'expired', fn ($q) => $q->expired())
            ->when($status === 'expiring', fn ($q) => $q->where('status', 'aktif')
                ->whereBetween('expired', [now(), now()->addDays(7)]))
            ->when($status === 'nonaktif', fn ($q) => $q->where('status', 'nonaktif')->where('expired', '>=', now()));
    }
}
