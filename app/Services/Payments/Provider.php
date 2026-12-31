<?php

namespace App\Services\Payments;

interface Provider
{
    public function isConfigured(): bool;

    /** Returns the address of the provider's checkout page. */
    public function start(string $email, string $name, int $amountKobo, string $reference): string;

    public function check(string $reference): Result;
}
