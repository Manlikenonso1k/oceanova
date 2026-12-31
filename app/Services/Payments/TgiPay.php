<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TgiPay implements Provider
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.tgipay.integration_key')) !== '';
    }

    public function start(string $email, string $name, int $amountKobo, string $reference): string
    {
        [$first, $last] = array_pad(explode(' ', trim($name), 2), 2, '');

        $response = $this->http()->post('/payment/initiate', [
            'customerFirstName' => $first,
            'customerLastName' => $last,
            'customerEmail' => $email,
            'amount' => $amountKobo / 100, // TGI takes naira, not kobo.
            'transactionReference' => $reference,
            'currency' => 'NGN',
        ]);

        $url = (string) (data_get($response->json(), 'body.data.url') ?? data_get($response->json(), 'data.url') ?? data_get($response->json(), 'url') ?? '');

        if (! $response->successful() || $url === '') {
            throw new RuntimeException('TGI Pay did not start the payment (HTTP '.$response->status().').');
        }

        return $url;
    }

    public function check(string $reference): Result
    {
        $response = $this->http()->get('/payment/status/'.rawurlencode($reference));

        if (! $response->successful()) {
            throw new RuntimeException('TGI Pay status check failed (HTTP '.$response->status().').');
        }

        // Use the transaction itself. The outer "success" only means the
        // request worked, and must never confirm an unpaid booking.
        $data = data_get($response->json(), 'body.data') ?? data_get($response->json(), 'data');

        if (! is_array($data)) {
            return new Result('unknown');
        }

        $theirs = trim((string) ($data['transactionReference'] ?? ''));
        if ($theirs !== '' && ! hash_equals($reference, $theirs)) {
            return new Result('mismatch');
        }

        $amount = $data['amount'] ?? null;

        return new Result(
            match (strtolower(trim((string) ($data['status'] ?? '')))) {
                'success', 'successful', 'completed', 'paid' => 'success',
                'failed', 'cancelled', 'canceled' => 'failed',
                'processing', 'pending', 'awaiting_payment', 'awaiting payment' => 'processing',
                default => 'unknown',
            },
            is_numeric($amount) ? (int) round($amount * 100) : null,
            isset($data['currency']) && is_string($data['currency']) ? strtoupper($data['currency']) : null,
        );
    }

    private function http()
    {
        return Http::baseUrl(rtrim((string) config('services.tgipay.base_url'), '/'))
            ->withHeaders(['integration-key' => config('services.tgipay.integration_key')])
            ->acceptJson()->timeout(30);
    }
}
