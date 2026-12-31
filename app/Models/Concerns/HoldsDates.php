<?php

namespace App\Models\Concerns;

use App\Models\Membership;
use App\Models\Payment;
use App\Models\Quote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Shared by room and tent bookings. ends_on is the first free day. */
trait HoldsDates
{
    public static function statuses(): array
    {
        return [
            'pending' => 'Waiting for staff',
            'pending_payment' => 'At checkout',
            'confirmed' => 'Confirmed',
            'review' => 'Needs checking',
            'rejected' => 'Declined',
            'cancelled' => 'Cancelled',
            'expired' => 'Checkout expired',
        ];
    }

    protected function dateCasts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'hold_expires_at' => 'datetime',
            'lines' => 'array',
            'guests' => 'integer',
            'subtotal_kobo' => 'integer',
            'discount_kobo' => 'integer',
            'total_kobo' => 'integer',
        ];
    }

    /** Confirmed bookings, and guests who are at checkout right now, hold their dates. */
    public function scopeBlocking(Builder $query, string $start, string $end): void
    {
        $query->whereDate('starts_on', '<', $end)
            ->whereDate('ends_on', '>', $start)
            ->where(fn (Builder $q) => $q->where('status', 'confirmed')
                ->orWhere(fn (Builder $q) => $q->where('status', 'pending_payment')->where('hold_expires_at', '>', now())));
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function days(): int
    {
        return max(1, (int) $this->starts_on->diffInDays($this->ends_on));
    }

    public function amountDueKobo(): int
    {
        return $this->payment_status === 'paid' ? 0 : $this->total_kobo;
    }

    public function payerName(): string
    {
        return $this->guest_name;
    }

    public function payerEmail(): string
    {
        return (string) $this->guest_email;
    }

    public function canBePaid(): bool
    {
        return $this->status === 'pending_payment' && $this->hold_expires_at?->isFuture() && $this->amountDueKobo() > 0;
    }
}
