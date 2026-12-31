<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Owner-controlled switches, edited on the Resort settings page. */
class Setting extends Model
{
    public const DEFAULTS = [
        'online_payment' => '1',
        'payment_provider' => 'tgipay',
        'hold_minutes' => '20',
        'swim_fee_kobo' => null,
        'service_charge_percent' => '0',
        'max_nights' => '30',
    ];

    protected $fillable = ['key', 'value'];

    public static function get(string $key): ?string
    {
        $row = static::query()->where('key', $key)->first();

        return $row ? $row->value : (self::DEFAULTS[$key] ?? null);
    }

    public static function int(string $key): int
    {
        return (int) static::get($key);
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
    }
}
