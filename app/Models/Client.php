<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['surname', 'forename', 'email', 'telephone', 'is_member', 'member_until', 'notes'])]
class Client extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_member'    => 'boolean',
            'member_until' => 'date',
            'archived_at'  => 'datetime',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function account(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * A telephone number is how the desk recognises a client (FR-02-15) and
     * how an online registration finds the record the desk created. "20 12 34
     * 56", "20.12.34.56" and "20123456" are the same number, so they are
     * stored and searched in one form: digits, with a leading + if there was
     * one.
     */
    public static function normalizeTelephone(?string $telephone): ?string
    {
        if ($telephone === null) {
            return null;
        }

        $trimmed = trim($telephone);
        $digits  = preg_replace('/\D+/', '', $trimmed);

        return (str_starts_with($trimmed, '+') ? '+' : '').$digits;
    }

    protected function telephone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => self::normalizeTelephone($value));
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->forename.' '.$this->surname);
    }

    /** Membership is only live while it has not expired. */
    public function isMember(): bool
    {
        return $this->is_member
            && ($this->member_until === null || $this->member_until->isFuture());
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }
}
