<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;

/** One list of who may do what in the booking areas, and one way to email staff. */
class Staff
{
    public const MANAGERS = ['super_admin', 'admin', 'general_manager', 'manager', 'oceanova_manager'];

    public const RESERVATIONS = [...self::MANAGERS, 'front_desk'];

    public const GATE = [...self::RESERVATIONS, 'gate'];

    /** @param list<string> $roles */
    public static function is(array $roles): bool
    {
        return (bool) Auth::user()?->hasAnyRole($roles);
    }

    public static function isSuperAdmin(): bool
    {
        return self::is(['super_admin']);
    }

    /** A mail failure is logged and never undoes a booking or a payment. */
    public static function mail(array|string|null $to, Mailable $mail): void
    {
        if (blank($to)) {
            return;
        }

        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Email could not be sent.', ['mail' => $mail::class, 'reason' => $e->getMessage()]);
        }
    }
}
