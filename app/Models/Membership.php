<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Support\LagosClock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Membership extends Model implements Payable
{
    public const STATUSES = ['pending' => 'Waiting for payment', 'active' => 'Active', 'suspended' => 'Suspended'];

    protected $fillable = ['number', 'membership_plan_id', 'name', 'email', 'phone', 'address', 'next_of_kin_name', 'next_of_kin_phone',
        'allergies', 'genotype', 'health_notes', 'health_consent_at', 'status', 'starts_on', 'ends_on', 'card_uid', 'card_linked_at'];

    protected $hidden = ['allergies', 'genotype', 'health_notes', 'card_uid'];

    protected $casts = [
        'allergies' => 'encrypted', 'genotype' => 'encrypted', 'health_notes' => 'encrypted',
        'health_consent_at' => 'datetime', 'card_linked_at' => 'datetime',
        'starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(MembershipVisit::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** ends_on is the last valid day. */
    public function isValid(): bool
    {
        $today = LagosClock::today();

        return $this->status === 'active' && $this->starts_on && $this->ends_on
            && $this->starts_on->toDateString() <= $today && $this->ends_on->toDateString() >= $today;
    }

    public function visitsThisMonth(): int
    {
        $today = LagosClock::now();

        return $this->visits()->where('kind', 'entrance')->where('allowed', true)
            ->whereDate('visited_on', '>=', $today->copy()->startOfMonth()->toDateString())
            ->whereDate('visited_on', '<=', $today->toDateString())
            ->count();
    }

    /** Null means unlimited. */
    public function visitsLeft(): ?int
    {
        return $this->plan->monthly_visits === null ? null : max(0, $this->plan->monthly_visits - $this->visitsThisMonth());
    }

    /** The discount is only ever given to a membership that is valid today. */
    public static function findValid(?string $number, ?string $email = null): ?self
    {
        if (blank($number)) {
            return null;
        }

        $membership = self::query()->with('plan')->where('number', strtoupper(trim($number)))->first();

        if (! $membership?->isValid() || ($email !== null && strcasecmp(trim($email), $membership->email) !== 0)) {
            return null;
        }

        return $membership;
    }

    public static function newNumber(): string
    {
        do {
            $number = 'OCN-'.random_int(100000, 999999);
        } while (self::query()->where('number', $number)->exists());

        return $number;
    }

    /** Card readers write the same id in different ways: 04:a3:1f, 04A31F, 04 A3 1F. */
    public static function normaliseCard(?string $uid): ?string
    {
        $clean = strtoupper((string) preg_replace('/[^0-9a-z]/i', '', (string) $uid));

        return $clean === '' ? null : $clean;
    }

    public function amountDueKobo(): int
    {
        return (int) $this->plan?->price_kobo;
    }

    public function payerName(): string
    {
        return $this->name;
    }

    public function payerEmail(): string
    {
        return $this->email;
    }

    public function paymentLabel(): string
    {
        return "{$this->plan->name} membership, {$this->plan->valid_days} days";
    }

    public function paymentPrefix(): string
    {
        return 'MEMB';
    }

    public function canBePaid(): bool
    {
        return $this->status !== 'suspended' && $this->plan?->is_active && $this->amountDueKobo() > 0;
    }
}
