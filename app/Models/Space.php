<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Something a guest can book: one tent, both, or both with the beachfront. */
class Space extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_kobo', 'capacity', 'image', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'price_kobo' => 'integer', 'capacity' => 'integer'];

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(SpaceArea::class);
    }

    public function scopeOnSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
