<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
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
