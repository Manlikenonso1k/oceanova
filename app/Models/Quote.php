<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Support\LagosClock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A price for a group. rooms is [{room_type_id, quantity}], lines is [{label, quantity, unit_kobo}]. */
class Quote extends Model implements Payable
{
    public const STATUSES = ['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'review' => 'Needs checking', 'cancelled' => 'Cancelled'];

    protected $fillable = ['reference', 'group_enquiry_id', 'starts_on', 'ends_on', 'rooms', 'space_id', 'lines', 'discount_kobo', 'total_kobo',
        'valid_until', 'message', 'status', 'next_of_kin', 'address', 'sent_at'];

    protected $casts = ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'valid_until' => 'date:Y-m-d', 'rooms' => 'array', 'lines' => 'array',
        'discount_kobo' => 'integer', 'total_kobo' => 'integer', 'sent_at' => 'datetime'];

    protected static function booted(): void
    {
        // The total always follows the lines; nobody types it in.
        static::saving(function (Quote $quote): void {
            $quote->total_kobo = max(0, $quote->subtotalKobo() - (int) $quote->discount_kobo);
        });
    }

    public function subtotalKobo(): int
    {
        return (int) collect($this->lines ?? [])->sum(fn (array $l): int => (int) ($l['quantity'] ?? 0) * (int) ($l['unit_kobo'] ?? 0));
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(GroupEnquiry::class, 'group_enquiry_id');
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function roomBookings(): HasMany
    {
        return $this->hasMany(RoomBooking::class);
    }

    public function spaceBookings(): HasMany
    {
        return $this->hasMany(SpaceBooking::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function amountDueKobo(): int
    {
        return $this->status === 'paid' ? 0 : $this->total_kobo;
    }

    public function payerName(): string
    {
        return $this->enquiry->contact_name;
    }

    public function payerEmail(): string
    {
        return $this->enquiry->email;
    }

    public function paymentLabel(): string
    {
        return 'Group booking '.$this->reference;
    }

    public function paymentPrefix(): string
    {
        return 'GROUP';
    }

    public function canBePaid(): bool
    {
        return $this->status === 'sent' && $this->valid_until->toDateString() >= LagosClock::today() && $this->total_kobo > 0;
    }
}
