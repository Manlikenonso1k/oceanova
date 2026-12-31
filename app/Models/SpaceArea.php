<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A physical area. Two spaces that share an area cannot be booked together. */
class SpaceArea extends Model
{
    protected $fillable = ['name'];

    public function spaces(): BelongsToMany
    {
        return $this->belongsToMany(Space::class);
    }
}
