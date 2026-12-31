<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_kobo', 'capacity', 'features', 'image', 'sort_order', 'is_active'];

    protected $casts = ['features' => 'array', 'is_active' => 'boolean', 'price_kobo' => 'integer', 'capacity' => 'integer'];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function scopeOnSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
