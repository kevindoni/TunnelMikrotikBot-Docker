<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = auth()->user();

        $filter = $request->query('filter');
        $status = $request->query('status');
        $search = $request->string('q')->trim()->toString();

        $invoices = Invoice::query()
            ->where('user_id', $user->id)
            ->when($status, function ($query, $value) {
                if (in_array(strtoupper($value), ['PAID', 'UNPAID', 'EXPIRED'], true)) {
                    $query->where('status', strtoupper($value));
                }
            })
            ->when($filter, function ($query, $value) {
                return match ($value) {
                    'paid' => $query->where(fn ($q) => $q->whereNotNull('paid_at')->orWhere('status', 'PAID')),
                    'unpaid' => $query->where(fn ($q) => $q->whereNull('paid_at')->where('status', 'UNPAID')),
                    default => $query,
                };
            })
            ->search($search)
            ->latest()
            ->paginate(6)
            ->withQueryString();

        $invoicesAll = $user->invoices();

        $debit = (float) (clone $invoicesAll)->where('total_amount', '>=', 0)->sum('total_amount');
        $credit = (float) (clone $invoicesAll)->where('total_amount', '<', 0)->sum('total_amount');
        $saldo = $debit + $credit;

        $tunnelsQuery = $user->tunnels();

        $summary = [
            'total' => (clone $tunnelsQuery)->count(),
            'aktif' => (clone $tunnelsQuery)->active()->count(),
            'expired' => (clone $tunnelsQuery)->expired()->count(),
            'expiring' => (clone $tunnelsQuery)->where('status', 'aktif')
                ->whereBetween('expired', [now(), now()->addDays(7)])
                ->count(),
            'nonaktif' => (clone $tunnelsQuery)->where('status', 'nonaktif')->where('expired', '>=', now())->count(),
        ];

        $invoicePending = (clone $invoicesAll)->where(function ($q) {
            $q->where('status', 'UNPAID')->orWhereNull('paid_at');
        })->count();

        $invoicePaid = (clone $invoicesAll)->where(function ($q) {
            $q->where('status', 'PAID')->orWhereNotNull('paid_at');
        })->count();

        $recentTunnels = $user->tunnels()->orderByDesc('created_at')->limit(3)->get();
        $expiringTunnels = $user->tunnels()
            ->where('status', 'aktif')
            ->whereBetween('expired', [now(), now()->addDays(7)])
            ->orderBy('expired')
            ->get();

        return view('dashboard', [
            'saldo' => formatRupiah($saldo),
            'saldoRaw' => $saldo,
            'tunnel' => $summary['total'],
            'tunnelSummary' => $summary,
            'invoicePending' => $invoicePending,
            'invoicePaid' => $invoicePaid,
            'invoices' => $invoices,
            'recentTunnels' => $recentTunnels,
            'expiringTunnels' => $expiringTunnels,
            'filter' => $filter,
            'statusFilter' => $status,
            'search' => $search,
        ]);
    }
}
