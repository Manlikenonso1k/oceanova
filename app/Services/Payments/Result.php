<?php

namespace App\Services\Payments;

/** What a provider says about a payment. status: success, failed, processing, mismatch or unknown. */
final class Result
{
    public function __construct(
        public readonly string $status,
        public readonly ?int $amountKobo = null,
        public readonly ?string $currency = null,
    ) {}
}
