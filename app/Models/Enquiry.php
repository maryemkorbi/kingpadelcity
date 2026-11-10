<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A request arriving from one of the four forms on the public site. */
#[Fillable([
    'client_id', 'contact_name', 'email', 'telephone', 'company',
    'event_type', 'participants', 'preferred_date', 'message', 'source',
])]
class Enquiry extends Model
{
    use HasFactory;

    public const STAGE_NEW       = 'nouvelle';
    public const STAGE_CONTACTED = 'contactee';
    public const STAGE_QUOTED    = 'devis_envoye';
    public const STAGE_WON       = 'gagnee';
    public const STAGE_LOST      = 'perdue';

    public const STAGES = [
        self::STAGE_NEW,
        self::STAGE_CONTACTED,
        self::STAGE_QUOTED,
        self::STAGE_WON,
        self::STAGE_LOST,
    ];

    protected function casts(): array
    {
        return ['preferred_date' => 'date'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }
}
