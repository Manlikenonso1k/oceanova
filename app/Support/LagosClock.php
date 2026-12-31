<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Booking dates are Lagos calendar dates. The server clock is UTC. */
class LagosClock
{
    public static function now(): Carbon
    {
        return Carbon::now(config('oceanova.timezone'));
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }
}
