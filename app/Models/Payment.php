<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money actually received. Payment is taken at reception, never online, so a
 * payment row exists only once the client has arrived and settled.
 */
#[Fillable(['booking_id', 'amount', 'method', 'paid_at', 'received_by'])]
class Payment extends Model
{
    use HasFactory;

    public const METHOD_CASH     = 'especes';
    public const METHOD_CARD     = 'carte';
    public const METHOD_TRANSFER = 'virement';

    public const METHODS = [
        self::METHOD_CASH,
        self::METHOD_CARD,
        self::METHOD_TRANSFER,
    ];

    protected function casts(): array
    {
        return [
            'amount'  => 'decimal:3',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Receipt numbers come from a database sequence, so they never repeat. */
    public function getReceiptReferenceAttribute(): string
    {
        return 'REC-'.str_pad((string) $this->receipt_number, 6, '0', STR_PAD_LEFT);
    }
}
