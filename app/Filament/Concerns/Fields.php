<?php

namespace App\Filament\Concerns;

use App\Support\Money;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Str;

/** Small form and table pieces shared by the resort screens. */
class Fields
{
    /** Staff type naira. The database keeps whole kobo. */
    public static function naira(string $name, string $label = 'Price'): TextInput
    {
        return TextInput::make($name)->label($label)->prefix('₦')->numeric()->minValue(0)->maxValue(1_000_000_000)
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round((float) $state * 100));
    }

    public static function moneyColumn(string $name, string $label = 'Price'): TextColumn
    {
        return TextColumn::make($name)->label($label)->formatStateUsing(fn ($state) => Money::naira($state))->placeholder('Not set')->sortable();
    }

    public static function percent(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->integer()->minValue(0)->maxValue(100)->suffix('%')->default(0)->required();
    }

    public static function name(): TextInput
    {
        return TextInput::make('name')->required()->maxLength(255);
    }

    /** The slug is set once, so links and forms keep working after a rename. */
    public static function withSlug(string $model): \Closure
    {
        return function (array $data) use ($model): array {
            $base = $slug = Str::slug($data['name']) ?: 'item';
            for ($i = 2; $model::query()->where('slug', $slug)->exists(); $i++) {
                $slug = "$base-$i";
            }

            return [...$data, 'slug' => $slug];
        };
    }

    public static function bookingStatus(array $labels): TextColumn
    {
        return TextColumn::make('status')->badge()
            ->formatStateUsing(fn (string $state): string => $labels[$state] ?? $state)
            ->color(fn (string $state): string => match ($state) {
                'confirmed', 'paid', 'active', 'success', 'booked' => 'success',
                'pending', 'pending_payment', 'new', 'sent', 'initiated', 'processing' => 'warning',
                'review', 'rejected', 'suspended', 'failed' => 'danger',
                default => 'gray',
            });
    }
}
