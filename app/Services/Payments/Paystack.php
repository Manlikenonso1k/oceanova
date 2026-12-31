<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class Paystack implements Provider
{
    public function isConfigured(): bool
    {
        return str_starts_with((string) config('services.paystack.secret_key'), 'sk_');
    }

    public function start(string $email, string $name, int $amountKobo, string $reference): string
    {
        $response = $this->http()->post('/transaction/initialize', [
            'email' => $email,
            'amount' => $amountKobo,
            'currency' => 'NGN',
            'reference' => $reference,
            'callback_url' => route('payments.paystack.callback'),
        ]);

        $url = (string) $response->json('data.authorization_url', '');

        if (! $response->successful() || $url === '') {
            throw new RuntimeException('Paystack did not start the payment (HTTP '.$response->status().').');
        }

        return $url;
    }

    public function check(string $reference): Result
    {
        $response = $this->http()->get('/transaction/verify/'.rawurlencode($reference));

        if (! $response->successful()) {
            throw new RuntimeException('Paystack status check failed (HTTP '.$response->status().').');
        }

        $data = (array) $response->json('data');

        if (($data['reference'] ?? $reference) !== $reference) {
            return new Result('mismatch');
        }

        return new Result(
            match ($data['status'] ?? '') {
                'success' => 'success',
                'failed', 'reversed', 'abandoned' => 'failed',
                'pending', 'ongoing', 'processing', 'queued' => 'processing',
                default => 'unknown',
            },
            // Paystack always reports the amount, so a missing one is a mismatch.
            (int) ($data['amount'] ?? 0),
            strtoupper((string) ($data['currency'] ?? '')),
        );
    }

    /** HMAC-SHA512 of the raw request body. */
    public function signatureIsValid(string $body, string $signature): bool
    {
        return $this->isConfigured() && $signature !== ''
            && hash_equals(hash_hmac('sha512', $body, (string) config('services.paystack.secret_key')), $signature);
    }

    private function http()
    {
        return Http::baseUrl(rtrim((string) config('services.paystack.base_url'), '/'))
            ->withToken((string) config('services.paystack.secret_key'))
            ->acceptJson()->timeout(30);
    }
}
