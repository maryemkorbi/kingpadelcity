<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A price band. Rates are never edited in place: a price change creates a new
 * row with a new valid_from, so that a booking taken before the change can
 * still be explained (FR-08-06).
 */
#[Fillable(['label', 'applies_from', 'applies_to', 'standard_amount', 'member_amount', 'valid_from', 'valid_until'])]
class Rate extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'standard_amount' => 'decimal:3',
            'member_amount'   => 'decimal:3',
            'valid_from'      => 'date',
            'valid_until'     => 'date',
        ];
    }

    /**
     * The rate in force for a given moment, or null if the club has no price
     * band covering that hour.
     */
    public static function activeFor(Carbon $moment): ?self
    {
        $time = $moment->format('H:i:s');

        return static::query()
            ->where('valid_from', '<=', $moment->toDateString())
            ->where(fn ($q) => $q->whereNull('valid_until')
                                 ->orWhere('valid_until', '>=', $moment->toDateString()))
            ->where('applies_from', '<=', $time)
            ->where('applies_to', '>', $time)
            ->orderByDesc('valid_from')
            ->first();
    }

    public function amountFor(?Client $client): string
    {
        return $client?->isMember() ? $this->member_amount : $this->standard_amount;
    }
}
