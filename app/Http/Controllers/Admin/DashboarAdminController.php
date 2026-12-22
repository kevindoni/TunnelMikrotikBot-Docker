<?php

namespace App\Http\Controllers\Admin;

use App\Models\Invoice;
use App\Models\Tunnel;
use App\Models\User;
use Illuminate\Http\Request;

class DashboarAdminController
{
    public const PERIODS = [3, 6, 12];
    public const DEFAULT_PERIOD = 6;

    public function __invoke(Request $request)
    {
        $period = (int) $request->query('period', self::DEFAULT_PERIOD);

        if (! in_array($period, self::PERIODS, true)) {
            $period = self::DEFAULT_PERIOD;
        }

        $periodStart = now()->subMonthsNoOverflow($period - 1)->startOfMonth();

        $tunnelsQuery = Tunnel::query();
        $invoicesQuery = Invoice::query();

        $stats = [
            'users' => User::count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'tunnels' => (clone $tunnelsQuery)->count(),
            'tunnels_active' => (clone $tunnelsQuery)->active()->count(),
            'tunnels_expired' => (clone $tunnelsQuery)->expired()->count(),
            'tunnels_nonaktif' => (clone $tunnelsQuery)->where('status', 'nonaktif')->where('expired', '>=', now())->count(),
            'tunnels_auto_renew' => (clone $tunnelsQuery)->where('auto_renew', true)->count(),
            'tunnels_expiring' => (clone $tunnelsQuery)->where('status', 'aktif')
                ->whereBetween('expired', [now(), now()->addDays(7)])
                ->count(),
            'invoices' => (clone $invoicesQuery)->count(),
            'invoices_unpaid' => (clone $invoicesQuery)->where('status', 'UNPAID')->count(),
            'invoices_paid' => (clone $invoicesQuery)->where('status', 'PAID')->count(),
            'invoices_expired' => (clone $invoicesQuery)->where('status', 'EXPIRED')->count(),
            'revenue' => (float) (clone $invoicesQuery)->where('total_amount', '>', 0)->sum('total_amount'),
            'topup_paid' => (float) (clone $invoicesQuery)->where('total_amount', '>', 0)->sum('total_amount'),
            'tunnel_sales' => (float) (clone $invoicesQuery)->where('total_amount', '<', 0)->sum('total_amount'),
            'period_new_users' => User::where('created_at', '>=', $periodStart)->count(),
            'period_new_tunnels' => Tunnel::where('created_at', '>=', $periodStart)->count(),
            'period_topup_paid' => (float) (clone $invoicesQuery)->where('status', 'PAID')
                ->where('total_amount', '>', 0)
                ->where('created_at', '>=', $periodStart)
                ->sum('total_amount'),
            'period_tunnel_sales' => (float) (clone $invoicesQuery)->where('status', 'PAID')
                ->where('total_amount', '<', 0)
                ->where('created_at', '>=', $periodStart)
                ->sum('total_amount'),
        ];

        $recentUsers = User::with('roles')->latest()->limit(5)->get();
        $recentTunnels = Tunnel::with('user')->latest()->limit(5)->get();
        $recentInvoices = Invoice::with('user')->latest()->limit(5)->get();
        $expiringTunnels = Tunnel::with('user')
            ->where('status', 'aktif')
            ->whereBetween('expired', [now(), now()->addDays(7)])
            ->orderBy('expired')
            ->limit(10)
            ->get();

        $monthlyRegistrations = collect(range($period - 1, 0))->map(function ($monthsAgo) {
            $date = now()->subMonthsNoOverflow($monthsAgo)->startOfMonth();

            return [
                'label' => $date->translatedFormat('M'),
                'full_label' => $date->translatedFormat('M Y'),
                'count' => User::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count(),
            ];
        })->values();

        $monthlyFinance = collect(range($period - 1, 0))->map(function ($monthsAgo) {
            $date = now()->subMonthsNoOverflow($monthsAgo)->startOfMonth();

            $topup = (float) Invoice::where('status', 'PAID')
                ->where('total_amount', '>', 0)
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('total_amount');

            $sales = (float) Invoice::where('status', 'PAID')
                ->where('total_amount', '<', 0)
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('total_amount');

            return [
                'label' => $date->translatedFormat('M'),
                'full_label' => $date->translatedFormat('M Y'),
                'topup' => $topup,
                'sales' => abs($sales),
                'tunnels' => Tunnel::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count(),
            ];
        })->values();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentUsers' => $recentUsers,
            'recentTunnels' => $recentTunnels,
            'recentInvoices' => $recentInvoices,
            'expiringTunnels' => $expiringTunnels,
            'monthlyRegistrations' => $monthlyRegistrations,
            'monthlyFinance' => $monthlyFinance,
            'period' => $period,
            'periods' => self::PERIODS,
            'periodStart' => $periodStart,
        ]);
    }
}
