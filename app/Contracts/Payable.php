<?php

namespace App\Contracts;

/** Anything a guest can pay for online. */
interface Payable
{
    public function amountDueKobo(): int;

    public function payerName(): string;

    public function payerEmail(): string;

    /** What the guest sees on receipts, for example "Single room, 3 to 5 Feb 2027". */
    public function paymentLabel(): string;

    public function paymentPrefix(): string;

    /** May the guest be sent to checkout right now? */
    public function canBePaid(): bool;
}
