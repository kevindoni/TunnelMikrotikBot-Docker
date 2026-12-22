<?php

namespace App\Http\Controllers\Tripay;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class CallbackPaymentController extends Controller
{
    public function handle(Request $request)
    {
        $privateKey = (string) config('tripay.private_key');

        if ($privateKey === '') {
            return Response::json([
                'success' => false,
                'message' => 'Callback secret is not configured',
            ]);
        }

        $callbackSignature = (string) $request->server('HTTP_X_CALLBACK_SIGNATURE');
        $json = $request->getContent();
        $signature = hash_hmac('sha256', $json, $privateKey);

        if (! hash_equals($signature, $callbackSignature)) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid signature',
            ]);
        }

        if ('payment_status' !== (string) $request->server('HTTP_X_CALLBACK_EVENT')) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid callback event, no action was taken',
            ]);
        }

        $data = json_decode($json);

        if (JSON_ERROR_NONE !== json_last_error()) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid data sent by tripay',
            ]);
        }

        if (! is_object($data) || empty($data->reference) || ! isset($data->status)) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid callback payload, no action was taken',
            ]);
        }

        $reference = $data->reference;
        $status = strtoupper((string) $data->status);
        /*
        |--------------------------------------------------------------------------
        | Proses callback untuk closed payment
        |--------------------------------------------------------------------------
        */

        if (1 === (int) ($data->is_closed_payment ?? 0)) {
            $invoice = Invoice::where('reference', $reference)
                ->where('status', '!=', 'PAID')
                ->first();

            if (!$invoice) {
                return Response::json([
                    'success' => false,
                    'message' => 'No invoice found or already paid: ' . $reference,
                ]);
            }

            $invoice->update([
                'status' => $status,
                'paid_at' => now(),
                'total_amount' => $data->amount_received ?? $invoice->amount
            ]);

            ActivityLogger::log('topup.callback_' . strtolower($status), 'Callback Tripay diterima: invoice ' . $reference . ' berstatus ' . $status . '.', [
                'category' => 'topup',
                'user' => $invoice->user,
                'subject' => $invoice,
                'meta' => ['referensi' => $reference, 'status' => $status],
            ]);

            return Response::json(['success' => true]);
        }


        /*
        |--------------------------------------------------------------------------
        | Proses callback untuk open payment
        |--------------------------------------------------------------------------
        */

        // $invoice = Invoice::where('reference', $reference)
        //     ->where('status', 'UNPAID')
        //     ->first();

        // if (!$invoice) {
        //     return Response::json([
        //         'success' => false,
        //         'message' => 'Invoice not found or current status is not UNPAID',
        //     ]);
        // }

        // if ((int) $data->total_amount !== (int) $invoice->total_amount) {
        //     return Response::json([
        //         'success' => false,
        //         'message' => 'Invalid amount. Expected: ' . $invoice->total_amount . ' - Got: ' . $data->total_amount,
        //     ]);
        // }

        // switch ($data->status) {
        //     case 'PAID':
        //         $invoice->update(['status' => 'PAID']);
        //         return Response::json(['success' => true]);

        //     case 'EXPIRED':
        //         $invoice->update(['status' => 'EXPIRED']);
        //         return Response::json(['success' => true]);

        //     case 'FAILED':
        //         $invoice->update(['status' => 'FAILED']);
        //         return Response::json(['success' => true]);

        //     default:
        //         return Response::json([
        //             'success' => false,
        //             'message' => 'Unrecognized payment status',
        //         ]);
        // }
    }
}
