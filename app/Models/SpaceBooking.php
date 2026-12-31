<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Models\Concerns\HoldsDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpaceBooking extends Model implements Payable
{
    use HoldsDates;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return $this->dateCasts();
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function foodPackage(): BelongsTo
    {
        return $this->belongsTo(FoodPackage::class);
    }

    public function itemName(): string
    {
        return $this->space?->name ?? 'Tent';
    }

    public function paymentLabel(): string
    {
        $last = $this->ends_on->copy()->subDay();

        return $this->itemName().', '.($this->days() === 1
            ? $this->starts_on->format('j M Y')
            : $this->starts_on->format('j M').' to '.$last->format('j M Y'));
    }

    public function paymentPrefix(): string
    {
        return 'TENT';
    }
}
