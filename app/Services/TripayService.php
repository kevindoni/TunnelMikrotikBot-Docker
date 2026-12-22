<?php

namespace App\Services;

class TripayService
{
    protected $tripay_api_key;
    protected $tripay_private_key;
    protected $tripay_merchant_code;
    protected $tripay_mode;

    public function __construct()
    {
        $this->tripay_api_key = config('tripay.api_key');
        $this->tripay_private_key = config('tripay.private_key');
        $this->tripay_merchant_code = config('tripay.merchant_code');
        $this->tripay_mode = config('tripay.mode') ?: 'sandbox';
    }

    protected function baseUrl(): string
    {
        return $this->tripay_mode === 'production'
            ? 'https://tripay.co.id/api/'
            : 'https://tripay.co.id/api-sandbox/';
    }

    protected function decodeResponse($response, $error)
    {
        if (! empty($error) || $response === false || $response === null) {
            return null;
        }

        $decoded = json_decode($response);

        if (! is_object($decoded) || ! isset($decoded->data) || ! is_object($decoded->data)) {
            return null;
        }

        return $decoded->data;
    }

    public function getPayments(): array
    {
        $apiKey = $this->tripay_api_key;

        if (empty($apiKey)) {
            return [];
        }

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_FRESH_CONNECT  => true,
            CURLOPT_URL            => $this->baseUrl() . 'merchant/payment-channel',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey],
            CURLOPT_FAILONERROR    => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        $decoded = json_decode(is_string($response) ? $response : '');

        if (! empty($error) || ! is_object($decoded) || empty($decoded->data) || ! is_array($decoded->data)) {
            return [];
        }

        return $decoded->data;
    }

    public function requestTransaction($amount, $method)
    {
        $apiKey       = $this->tripay_api_key;
        $privateKey   = $this->tripay_private_key;
        $merchantCode = $this->tripay_merchant_code;

        if (empty($apiKey) || empty($privateKey) || empty($merchantCode) || empty($method)) {
            return null;
        }

        $inv = 'INV-' . time();
        $user = auth()->user();
        $merchantRef  = $inv;
        $amount       = (int) $amount;

        $data = [
            'method' => $method,
            'merchant_ref'   => $merchantRef,
            'amount'         => $amount,
            'customer_name'  => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => $user->phone,
            'order_items'    => [
                [
                    'name'        => 'Topup Saldo',
                    'price'       => $amount,
                    'quantity'    => 1,
                ]
            ],
            'return_url'   => route('topup.history'),
            'expired_time' => (time() + (24 * 60 * 60)), // 24 jam
            'signature'    => hash_hmac('sha256', $merchantCode . $merchantRef . $amount, $privateKey)
        ];

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_FRESH_CONNECT  => true,
            CURLOPT_URL            => $this->baseUrl() . 'transaction/create',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey],
            CURLOPT_FAILONERROR    => false,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($data),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        return $this->decodeResponse($response, $error);
    }

    public function detailsTransaction($reference)
    {
        $apiKey = $this->tripay_api_key;

        if (empty($apiKey)) {
            return null;
        }

        $payload = ['reference' => $reference];

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_FRESH_CONNECT  => true,
            CURLOPT_URL            => $this->baseUrl() . 'transaction/detail?' . http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $apiKey],
            CURLOPT_FAILONERROR    => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);

        curl_close($curl);

        return $this->decodeResponse($response, $error);
    }
}
