<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipVisit extends Model
{
    protected $fillable = ['membership_id', 'gate_device_id', 'user_id', 'kind', 'allowed', 'reason', 'visited_on'];

    protected $casts = ['allowed' => 'boolean', 'visited_on' => 'date:Y-m-d'];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(GateDevice::class, 'gate_device_id');
    }
}
