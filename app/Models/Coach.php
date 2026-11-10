<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['staff_member_id', 'speciality', 'session_fee', 'biography', 'active'])]
class Coach extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'session_fee' => 'decimal:3',
            'active'      => 'boolean',
        ];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class);
    }

    /** A coaching session is a booking with this coach on it (FR-03-04). */
    public function sessions(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->staffMember?->full_name ?? '';
    }
}
