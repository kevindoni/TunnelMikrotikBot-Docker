<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        config(['app.locale' => 'id']);
        Carbon::setLocale('id');
        date_default_timezone_set('Asia/Jakarta');
        Paginator::useBootstrapFive();

        View::composer(['layouts.app', 'layouts.navbar', 'layouts.sidebar'], function ($view) {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();

            $expiringSoon = $user->tunnels()
                ->where('status', 'aktif')
                ->whereBetween('expired', [now(), now()->addDays(7)])
                ->orderBy('expired')
                ->get();

            $expiredCount = $user->tunnels()->where('expired', '<', now())->count();
            $pendingInvoices = $user->invoices()->whereNull('paid_at')->count();
            $tunnelsCount = $user->tunnels()->count();
            $tunnelsExpiringCount = $expiringSoon->count();

            $debit = (float) $user->invoices()->where('total_amount', '>=', 0)->sum('total_amount');
            $credit = (float) $user->invoices()->where('total_amount', '<', 0)->sum('total_amount');
            $saldo = $debit + $credit;

            $view->with([
                'expiringSoon' => $expiringSoon,
                'expiredCount' => $expiredCount,
                'pendingInvoices' => $pendingInvoices,
                'notificationCount' => $tunnelsExpiringCount + $expiredCount + $pendingInvoices,
                'tunnelsCount' => $tunnelsCount,
                'tunnelsExpiringCount' => $tunnelsExpiringCount,
                'sidebarSaldo' => formatRupiah($saldo),
                'sidebarAdminStats' => $user->isAdmin() ? [
                    'users' => \App\Models\User::count(),
                    'tunnels' => \App\Models\Tunnel::count(),
                    'transactions' => \App\Models\Invoice::count(),
                    'activity' => \App\Models\ActivityLog::count(),
                ] : ['users' => 0, 'tunnels' => 0, 'transactions' => 0, 'activity' => 0],
                'quickLinks' => $this->quickLinks($user),
            ]);
        });
    }

    /**
     * Build the list of quick navigation targets for the navbar search palette.
     */
    protected function quickLinks($user): array
    {
        $links = [
            ['label' => 'Dashboard', 'keywords' => 'beranda utama ringkasan', 'url' => route('dashboard'), 'icon' => 'activity'],
            ['label' => 'Daftar Tunnel', 'keywords' => 'tunnel vpn l2tp daftar', 'url' => route('tunnels.index'), 'icon' => 'server'],
            ['label' => 'Buat Tunnel Baru', 'keywords' => 'tambah baru tunnel l2tp', 'url' => route('tunnels.create'), 'icon' => 'plus-circle'],
            ['label' => 'Monitoring & Expiry', 'keywords' => 'masa aktif kedaluwarsa monitor', 'url' => route('tunnels.monitoring'), 'icon' => 'clock'],
            ['label' => 'Topup Saldo', 'keywords' => 'isi saldo pembayaran invoice', 'url' => route('topup.create'), 'icon' => 'credit-card'],
            ['label' => 'Riwayat Transaksi', 'keywords' => 'invoice transaksi pembayaran', 'url' => route('topup.history'), 'icon' => 'list'],
            ['label' => 'Profile & Password', 'keywords' => 'akun ganti password profil', 'url' => route('profile.edit', $user->phone), 'icon' => 'user'],
            ['label' => 'Panduan Penggunaan', 'keywords' => 'bantuan cara dokumentasi', 'url' => route('pages.guide'), 'icon' => 'book-open'],
        ];

        if ($user->isAdmin()) {
            $links[] = ['label' => 'Dashboard Admin', 'keywords' => 'admin statistik ringkasan laporan', 'url' => route('admin.dashboard'), 'icon' => 'shield'];
            $links[] = ['label' => 'Semua Tunnel (Admin)', 'keywords' => 'admin seluruh tunnel', 'url' => route('admin.tunnels'), 'icon' => 'layers'];
            $links[] = ['label' => 'Semua Transaksi (Admin)', 'keywords' => 'admin transaksi invoice topup pembayaran', 'url' => route('admin.transactions'), 'icon' => 'file-text'];
            $links[] = ['label' => 'Manajemen User', 'keywords' => 'admin pengguna role user', 'url' => route('users.index'), 'icon' => 'users'];
            $links[] = ['label' => 'Log Aktivitas', 'keywords' => 'admin audit log riwayat aktivitas', 'url' => route('admin.activity'), 'icon' => 'clipboard'];
            $links[] = ['label' => 'Status RouterOS', 'keywords' => 'admin routeros mikrotik status resource cpu', 'url' => route('admin.routeros'), 'icon' => 'cpu'];
            $links[] = ['label' => 'Pengaturan Harga', 'keywords' => 'admin pengaturan harga tarif biaya tunnel', 'url' => route('admin.settings'), 'icon' => 'settings'];
        }

        return $links;
    }
}
