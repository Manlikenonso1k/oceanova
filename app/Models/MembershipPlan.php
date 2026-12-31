<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_kobo', 'valid_days', 'monthly_visits', 'food_discount',
        'room_discount', 'tent_discount', 'swim_discount', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'price_kobo' => 'integer', 'valid_days' => 'integer', 'monthly_visits' => 'integer',
        'food_discount' => 'integer', 'room_discount' => 'integer', 'tent_discount' => 'integer', 'swim_discount' => 'integer'];

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function scopeOnSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** The member discount across tiers, such as "20%" or "5% to 10%". Null when no tier has one. */
    public static function discountText(string $column): ?string
    {
        $values = static::query()->onSale()->pluck($column)->filter()->sort()->values();

        return match (true) {
            $values->isEmpty() => null,
            $values->first() === $values->last() => $values->first().'%',
            default => $values->first().'% to '.$values->last().'%',
        };
    }

    public function visitsText(): string
    {
        return $this->monthly_visits === null ? 'Unlimited visits' : $this->monthly_visits.' visits a month';
    }

    /** @return list<string> */
    public function benefits(): array
    {
        return array_values(array_filter([
            $this->visitsText(),
            $this->food_discount ? "{$this->food_discount}% off food and drinks" : null,
            $this->room_discount ? "{$this->room_discount}% off rooms" : null,
            $this->tent_discount ? "{$this->tent_discount}% off tent bookings" : null,
            match (true) {
                $this->swim_discount === 100 => 'Free swimming',
                $this->swim_discount > 0 => "{$this->swim_discount}% off swimming",
                default => 'Swimming at the member rate',
            },
        ]));
    }
}
