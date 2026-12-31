<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One row for each attempt to pay. */
class Payment extends Model
{
    public const STATUSES = ['initiated' => 'Started', 'processing' => 'Processing', 'success' => 'Paid', 'failed' => 'Failed', 'review' => 'Needs checking'];

    protected $fillable = ['reference', 'provider', 'payable_type', 'payable_id', 'amount_kobo', 'status', 'note', 'paid_at', 'handled_at'];

    protected $casts = ['amount_kobo' => 'integer', 'paid_at' => 'datetime', 'handled_at' => 'datetime'];

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }
}
