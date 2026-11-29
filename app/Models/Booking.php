<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One occupation of one court over one period.
 *
 * A court booking and a coaching session are the same thing here: a session is
 * a booking that also carries a coach (FR-03-04). Keeping them in one table is
 * what allows a single database constraint to stop a coach and a client being
 * sold the same court at the same hour.
 */
#[Fillable([
    'court_id', 'client_id', 'coach_id', 'rate_id',
    'starts_at', 'ends_at', 'state', 'rate_applied',
    'held_until', 'notes', 'created_by',
    'cancelled_at', 'cancellation_reason', 'charge_stands',
])]
class Booking extends Model
{
    use HasFactory;

    public const STATE_HELD      = 'held';
    public const STATE_CONFIRMED = 'confirmed';
    public const STATE_CANCELLED = 'cancelled';
    public const STATE_NO_SHOW   = 'no_show';
    public const STATE_COMPLETED = 'completed';
    public const STATE_EXPIRED   = 'expired';

    /**
     * The states that occupy a court. These are exactly the states listed in
     * the WHERE clause of the bookings_no_overlap exclusion constraint: a
     * booking in any other state (cancelled, expired) has released its slot.
     *
     * A no-show keeps the court. The client did not come, but the slot was
     * sold and is still owed, so it cannot be sold a second time.
     */
    public const LIVE_STATES = [
        self::STATE_HELD,
        self::STATE_CONFIRMED,
        self::STATE_COMPLETED,
        self::STATE_NO_SHOW,
    ];

    /** How long a slot is reserved while the booking form is filled in. */
    public const HOLD_MINUTES = 10;

    protected function casts(): array
    {
        return [
            'starts_at'     => 'datetime',
            'ends_at'       => 'datetime',
            'held_until'    => 'datetime',
            'cancelled_at'  => 'datetime',
            'rate_applied'  => 'decimal:3',
            'charge_stands' => 'boolean',
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(Rate::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** Bookings that currently occupy their court. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('state', self::LIVE_STATES);
    }

    public function scopeForDay(Builder $query, string $date): Builder
    {
        return $query->whereDate('starts_at', $date);
    }

    public function isCoaching(): bool
    {
        return $this->coach_id !== null;
    }

    public function isPaid(): bool
    {
        return $this->payment !== null;
    }

    /** Duration in hours, used by the occupancy report. */
    public function durationHours(): float
    {
        return $this->starts_at->diffInMinutes($this->ends_at) / 60;
    }
}
