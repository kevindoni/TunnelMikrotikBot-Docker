<?php

namespace App\View\Components;

use Illuminate\View\Component;

class AppLayout extends Component
{
    public $title;

    public $subtitle;

    public $icon;

    public $breadcrumbs;

    public function __construct($title = 'TunnelMikrotikBot', $subtitle = null, $icon = 'layout', $breadcrumbs = null)
    {
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->icon = $icon;
        $this->breadcrumbs = $breadcrumbs ?? $this->buildBreadcrumbs();
    }

    /**
     * Build breadcrumb items from the current request path.
     *
     * @return array<int, array{label: string, url: string|null}>
     */
    protected function buildBreadcrumbs(): array
    {
        $path = trim(request()->path(), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        $crumbs = [['label' => 'Dashboard', 'url' => route('dashboard')]];

        if ($segments === [] || $segments === ['dashboard'] || $segments === ['admin', 'dashboard']) {
            return $crumbs;
        }

        $first = $segments[0];
        $second = $segments[1] ?? null;

        $push = function (string $label, ?string $url = null) use (&$crumbs) {
            $crumbs[] = ['label' => $label, 'url' => $url];
        };

        switch ($first) {
            case 'tunnels':
                if ($second === 'details' && isset($segments[2])) {
                    $push('Daftar Tunnel', route('tunnels.index'));
                    $push('Detail ' . $segments[2]);
                } elseif ($second === 'create') {
                    $push('Daftar Tunnel', route('tunnels.index'));
                    $push('Buat Tunnel');
                } elseif ($second === 'monitoring') {
                    $push('Daftar Tunnel', route('tunnels.index'));
                    $push('Monitoring');
                } else {
                    $push('Daftar Tunnel');
                }
                break;

            case 'topup':
                $push('Riwayat Transaksi', $second === 'riwayat' ? null : route('topup.history'));
                if ($second === 'transaksi') {
                    $push('Topup Saldo');
                } elseif ($second === 'riwayat') {
                    $crumbs[count($crumbs) - 1]['url'] = null;
                } elseif ($second !== null) {
                    $push('Detail Invoice');
                }
                break;

            case 'profile':
                $push('Profile & Password');
                break;

            case 'panduan':
                $push('Panduan Penggunaan');
                break;

            case 'search':
                $push('Pencarian');
                break;

            case 'admin':
                $push('Administrasi', null);
                if ($second === 'tunnels') {
                    $push('Semua Tunnel');
                } elseif ($second === 'transaksi') {
                    $push('Semua Transaksi');
                } elseif ($second === 'log-aktivitas') {
                    $push('Log Aktivitas');
                } elseif ($second === 'routeros') {
                    $push('Status RouterOS');
                } else {
                    $push('Dashboard Admin', $second === 'dashboard' ? null : route('admin.dashboard'));
                }
                break;

            case 'users':
                $push('Administrasi', null);
                $push('Manajemen User');
                break;

            case 'kebijakan-privasi':
                $push('Kebijakan Privasi');
                break;

            case 'syarat-ketentuan':
                $push('Syarat & Ketentuan');
                break;

            default:
                break;
        }

        return $crumbs;
    }

    public function render()
    {
        return view('layouts.app');
    }
}
