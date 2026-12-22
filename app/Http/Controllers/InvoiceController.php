<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\ActivityLogger;
use App\Services\TripayService;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    protected TripayService $tripayService;

    public function __construct(TripayService $tripayService)
    {
        $this->tripayService = $tripayService;
    }

    public function create()
    {
        $invoices = Invoice::query()
            ->where('user_id', auth()->id())
            ->where('description', 'Topup Saldo')
            ->latest()
            ->get();

        $payments = $this->tripayService->getPayments();
        $saldo = $this->currentSaldo();

        return view('topup.transaksi', [
            'invoices' => $invoices,
            'payments' => $payments,
            'saldo' => formatRupiah($saldo),
        ]);
    }

    public function history(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $invoices = $this->filteredQuery($request)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $saldo = $this->currentSaldo();

        $totals = [
            'in' => (float) auth()->user()->invoices()->where('total_amount', '>', 0)->sum('total_amount'),
            'out' => (float) auth()->user()->invoices()->where('total_amount', '<', 0)->sum('total_amount'),
        ];

        return view('topup.history', [
            'invoices' => $invoices,
            'saldo' => formatRupiah($saldo),
            'totals' => $totals,
            'statusFilter' => $status,
            'search' => $search,
        ]);
    }

    public function export(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $rows = $this->filteredQuery($request)->latest()->get();

        $filename = 'riwayat-transaksi-' . now()->format('Ymd-His') . '.csv';
        $filters = array_filter(['status' => $status, 'q' => $search], fn ($value) => $value !== null && $value !== '');

        ActivityLogger::log(
            'export.invoices',
            'Mengekspor ' . $rows->count() . ' riwayat transaksi ke CSV.',
            [
                'category' => 'export',
                'meta' => $filters !== [] ? $filters : ['filter' => 'semua'],
            ]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            Csv::put($out, [
                'No', 'Invoice', 'Merchant Ref', 'Jenis', 'Deskripsi', 'Metode', 'Nominal', 'Status', 'Dibuat', 'Dibayar',
            ]);

            foreach ($rows as $index => $invoice) {
                Csv::put($out, [
                    $index + 1,
                    $invoice->reference,
                    $invoice->merchant_ref,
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
            ->where('user_id', auth()->id())
            ->when($status, function ($query, $value) {
                if (in_array(strtoupper((string) $value), ['PAID', 'UNPAID', 'EXPIRED'], true)) {
                    $query->where('status', strtoupper((string) $value));
                }
            })
            ->when($search !== '', fn ($query) => $query->search($search));
    }

    public function show($reference)
    {
        $invoice = Invoice::query()
            ->where('reference', $reference)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $pay = null;

        if ($invoice->isUnpaid() && $invoice->isTopup()) {
            $pay = $this->tripayService->detailsTransaction($reference);
        }

        return view('topup.invoice', [
            'pay' => $pay,
            'invoice' => $invoice,
        ]);
    }

    public function store(Request $request)
    {
        if (empty($request->amount) || empty($request->method)) {
            throw ValidationException::withMessages([
                'amount' => 'Pilih jumlah saldo yang akan di topup',
                'method' => 'Pilih jenis pembayaran.',
            ]);
        }

        $request->validate([
            'amount' => ['required', 'numeric', 'min:10000'],
            'method' => ['required', 'string'],
        ]);

        $amount = (int) $request->amount;
        $method = $request->method;

        $invoiceData = $this->tripayService->requestTransaction($amount, $method);

        if (! is_object($invoiceData) || empty($invoiceData->reference)) {
            ActivityLogger::log('topup.failed', 'Percobaan topup saldo gagal dibuat di Tripay.', [
                'category' => 'topup',
                'meta' => ['nominal' => $amount, 'metode' => $method, 'alasan' => 'gagal membuat transaksi Tripay'],
            ]);

            return redirect()->route('topup.create')
                ->with('status-error', 'Gagal membuat transaksi Tripay. Periksa konfigurasi pembayaran atau coba lagi nanti.')
                ->withInput();
        }

        $user = auth()->user();

        $invoice = $user->invoices()->create([
            'reference' => $invoiceData->reference,
            'merchant_ref' => $invoiceData->merchant_ref ?? ('TINV-' . time()),
            'description' => 'Topup Saldo',
            'amount' => $amount,
            'method' => $invoiceData->payment_name ?? $method,
            'status' => 'UNPAID',
        ]);

        ActivityLogger::log('topup.created', 'Membuat invoice topup Rp. ' . formatRupiah($amount) . '.', [
            'category' => 'topup',
            'subject' => $invoice,
            'meta' => ['nominal' => $amount, 'metode' => $method, 'referensi' => $invoice->reference],
        ]);

        return redirect()->route('topup.show', $invoice->reference)
            ->with('status', 'Invoice berhasil dibuat, silahkan lanjutkan pembayaran.');
    }

    protected function currentSaldo(): float
    {
        $debit = (float) auth()->user()->invoices()->where('total_amount', '>=', 0)->sum('total_amount');
        $credit = (float) auth()->user()->invoices()->where('total_amount', '<', 0)->sum('total_amount');

        return $debit + $credit;
    }
}
