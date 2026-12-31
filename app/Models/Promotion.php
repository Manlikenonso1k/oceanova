<?php

namespace App\Models;

use App\Support\LagosClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    public const AREAS = ['all' => 'Everything', 'rooms' => 'Rooms', 'tents' => 'Tents', 'food' => 'Food packages'];

    protected $fillable = ['name', 'code', 'percent', 'applies_to', 'starts_on', 'ends_on', 'stay_from', 'stay_to', 'show_on_site', 'email_to_subscribers', 'emailed_at', 'is_active'];

    protected $casts = ['percent' => 'integer', 'starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'stay_from' => 'date:Y-m-d', 'stay_to' => 'date:Y-m-d',
        'show_on_site' => 'boolean', 'email_to_subscribers' => 'boolean', 'is_active' => 'boolean', 'emailed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(fn (Promotion $p) => $p->code = filled($p->code) ? strtoupper(trim($p->code)) : null);
    }

    public function scopeRunning(Builder $query): void
    {
        $today = LagosClock::today();
        $query->where('is_active', true)->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today);
    }

    public function covers(string $area, string $stayStart): bool
    {
        return in_array($this->applies_to, ['all', $area], true)
            && (! $this->stay_from || $this->stay_from->toDateString() <= $stayStart)
            && (! $this->stay_to || $this->stay_to->toDateString() >= $stayStart);
    }
}
