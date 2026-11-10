<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['enquiry_id', 'reference', 'line_items', 'total_amount', 'valid_until', 'issued_by'])]
class Quotation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'line_items'   => 'array',
            'total_amount' => 'decimal:3',
            'valid_until'  => 'date',
            'issued_at'    => 'datetime',
            'accepted_at'  => 'datetime',
            'refused_at'   => 'datetime',
        ];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }
}
