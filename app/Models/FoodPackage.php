<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FoodPackage extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_kobo', 'meal_options', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'price_kobo' => 'integer'];

    public function scopeOnSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
