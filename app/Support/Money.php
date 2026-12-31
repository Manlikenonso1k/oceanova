<?php

namespace App\Support;

/** Money is stored in whole kobo and shown in naira. */
class Money
{
    public static function naira(?int $kobo): string
    {
        if ($kobo === null) {
            return 'Price on request';
        }

        return '₦'.number_format($kobo / 100, $kobo % 100 === 0 ? 0 : 2);
    }

    public static function percentOf(int $kobo, int $percent): int
    {
        return (int) round($kobo * $percent / 100);
    }
}
