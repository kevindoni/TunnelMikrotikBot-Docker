<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ActivityLogger;
use App\Support\Csv;
use Illuminate\Http\Request;

class AdminTransactionController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $invoices = $this->filteredQuery($request)
            ->with('user')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $salesQuery = Invoice::where('total_amount', '<', 0);
        $salesTotal = (float) (clone $salesQuery)->sum('total_amount');
        $salesCount = (clone $salesQuery)->count();

        $renewalQuery = (clone $salesQuery)->where('description', Invoice::DESCRIPTION_RENEWAL);
        $renewalTotal = (float) (clone $renewalQuery)->sum('total_amount');
        $renewalCount = (clone $renewalQuery)->count();

        $summary = [
            'total' => Invoice::count(),
            'paid' => Invoice::where('status', 'PAID')->count(),
            'unpaid' => Invoice::where('status', 'UNPAID')->count(),
            'expired' => Invoice::where('status', 'EXPIRED')->count(),
            'topup_paid' => (float) Invoice::where('total_amount', '>', 0)->sum('total_amount'),
            'tunnel_sales' => $salesTotal,
            'tunnel_sales_count' => $salesCount,
            'renewal_sales' => $renewalTotal,
            'renewal_count' => $renewalCount,
            'purchase_sales' => $salesTotal - $renewalTotal,
            'purchase_count' => $salesCount - $renewalCount,
        ];

        return view('admin.transactions.index', [
            'invoices' => $invoices,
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

        $filename = 'semua-transaksi-' . now()->format('Ymd-His') . '.csv';
        $filters = array_filter(['status' => $status, 'q' => $search], fn ($value) => $value !== null && $value !== '');

        ActivityLogger::log(
            'export.admin_invoices',
            'Mengekspor ' . $rows->count() . ' data transaksi (admin) ke CSV.',
            [
                'category' => 'export',
                'meta' => $filters !== [] ? $filters : ['filter' => 'semua'],
            ]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            Csv::put($out, [
                'No', 'Invoice', 'Merchant Ref', 'Pengguna', 'Email', 'Jenis', 'Deskripsi', 'Metode', 'Nominal',
                'Status', 'Dibuat', 'Dibayar',
            ]);

            foreach ($rows as $index => $invoice) {
                Csv::put($out, [
                    $index + 1,
                    $invoice->reference,
                    $invoice->merchant_ref,
                    $invoice->user->name ?? '-',
                    $invoice->user->email ?? '-',
                    $invoice->descriptionLabel(),
                    $invoice->description,
                    $invoice->method ?? '-',
                    $invoice->signedAmount(),
                    strtoupper((string) $invoice->status),
                    $invoice->created_at?->format('Y-m-d H:i:s') ?? '-',
                    $invoice->paid_at?->format('Y-m-d H:i:s') ?? '-',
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

        return Invoice::query()
            ->when($status, function ($query, $value) {
                if (in_array(strtoupper((string) $value), ['PAID', 'UNPAID', 'EXPIRED'], true)) {
                    $query->where('status', strtoupper((string) $value));
                }
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->search($search)
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', '%' . $search . '%')
                                ->orWhere('email', 'like', '%' . $search . '%')
                                ->orWhere('username', 'like', '%' . $search . '%');
                        });
                });
            });
    }
}
