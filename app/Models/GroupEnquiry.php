<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupEnquiry extends Model
{
    public const EVENT_TYPES = ['retreat' => 'Retreat', 'training' => 'Training', 'convention' => 'Convention', 'summit' => 'Summit',
        'team' => 'Team outing', 'family' => 'Family gathering', 'wedding' => 'Wedding', 'party' => 'Party', 'other' => 'Something else'];

    public const STATUSES = ['new' => 'New', 'quoted' => 'Quote sent', 'booked' => 'Booked', 'closed' => 'Closed'];

    protected $fillable = ['reference', 'contact_name', 'email', 'phone', 'organisation', 'event_type', 'starts_on', 'ends_on', 'people',
        'people_per_room', 'rooms', 'space_id', 'food_package_id', 'allergies', 'notes', 'status'];

    protected $casts = ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'rooms' => 'array', 'allergies' => 'encrypted', 'people' => 'integer'];

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function foodPackage(): BelongsTo
    {
        return $this->belongsTo(FoodPackage::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }
}
