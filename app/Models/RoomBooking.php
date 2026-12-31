<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Models\Concerns\HoldsDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBooking extends Model implements Payable
{
    use HoldsDates;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return $this->dateCasts();
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function itemName(): string
    {
        return $this->roomType?->name ?? 'Room';
    }

    public function paymentLabel(): string
    {
        return $this->itemName().', '.$this->starts_on->format('j M').' to '.$this->ends_on->format('j M Y');
    }

    public function paymentPrefix(): string
    {
        return 'ROOM';
    }
}
