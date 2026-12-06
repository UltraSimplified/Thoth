<?php

namespace App\Models;

use App\CelticCrossPosition;
use App\Models\Concerns\BelongsToMember;
use Database\Factories\SpreadCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A card placed in one position of a spread, with whether it rang true once the member read the interpretation.
 *
 * @property int $id
 * @property int $user_id The member this record belongs to
 * @property int $spread_id
 * @property CelticCrossPosition $position
 * @property int $card_id
 * @property bool|null $rings_true Null until the member answers, or after they clear the answer
 */
#[Fillable(['spread_id', 'position', 'card_id', 'rings_true'])]
class SpreadCard extends Model
{
    /** @use HasFactory<SpreadCardFactory> */
    use BelongsToMember, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => CelticCrossPosition::class,
            'rings_true' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Spread, $this>
     */
    public function spread(): BelongsTo
    {
        return $this->belongsTo(Spread::class);
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
