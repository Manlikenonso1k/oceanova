<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A card reader at the entrance. Only a hash of its key is stored. */
class GateDevice extends Model
{
    protected $fillable = ['name', 'token_hash', 'is_active', 'last_seen_at'];

    protected $hidden = ['token_hash'];

    protected $casts = ['is_active' => 'boolean', 'last_seen_at' => 'datetime'];

    /** Returns the plain key. It is shown once and cannot be read again. */
    public function issueToken(): string
    {
        $token = 'gate_'.Str::random(48);
        $this->token_hash = hash('sha256', $token);

        return $token;
    }

    public static function fromToken(?string $token): ?self
    {
        return blank($token) ? null : self::query()->where('is_active', true)->where('token_hash', hash('sha256', $token))->first();
    }
}
