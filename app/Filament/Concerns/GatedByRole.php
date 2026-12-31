<?php

namespace App\Filament\Concerns;

use App\Support\Staff;

/** Every resort screen says who may see and change it. Nobody else gets in. */
trait GatedByRole
{
    /** @return list<string> */
    protected static function viewers(): array
    {
        return Staff::MANAGERS;
    }

    /** @return list<string> */
    protected static function editors(): array
    {
        return static::viewers();
    }

    public static function canViewAny(): bool
    {
        return Staff::is(static::viewers());
    }

    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return Staff::is(static::editors());
    }

    public static function canEdit($record): bool
    {
        return Staff::is(static::editors());
    }

    /** Records are switched off or cancelled, so that history stays. */
    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
