<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMember;
use App\ReadingCardKind;
use Database\Factories\ReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id The member this record belongs to
 * @property int $day_id
 * @property int $card_id
 * @property string|null $question
 * @property string|null $interpretation_notes
 */
#[Fillable(['day_id', 'card_id', 'question', 'interpretation_notes'])]
class Reading extends Model
{
    /** @use HasFactory<ReadingFactory> */
    use BelongsToMember, HasFactory;

    /**
     * Free text is encrypted at rest with the app key (see the member-privacy spec).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question' => 'encrypted',
            'interpretation_notes' => 'encrypted',
        ];
    }

    /**
     * The longest stretch of interpretation notes sent to a hover popover. The day page shows the whole text.
     */
    private const PREVIEW_LENGTH = 600;

    /**
     * The interpretation notes cut to a length that suits a popover, or null when there are none.
     */
    public function interpretationPreview(): ?string
    {
        $notes = trim((string) $this->interpretation_notes);

        return $notes === '' ? null : Str::limit($notes, self::PREVIEW_LENGTH, '…');
    }

    /**
     * @return BelongsTo<Day, $this>
     */
    public function day(): BelongsTo
    {
        return $this->belongsTo(Day::class);
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * Jumpers in the order they appeared while shuffling.
     *
     * @return HasMany<ReadingCard, $this>
     */
    public function jumpers(): HasMany
    {
        return $this->cardsOfKind(ReadingCardKind::Jumper);
    }

    /**
     * Clarifiers in the order they were drawn.
     *
     * @return HasMany<ReadingCard, $this>
     */
    public function clarifiers(): HasMany
    {
        return $this->cardsOfKind(ReadingCardKind::Clarifier);
    }

    /**
     * @return HasMany<ReadingCard, $this>
     */
    private function cardsOfKind(ReadingCardKind $kind): HasMany
    {
        return $this->hasMany(ReadingCard::class)
            ->where('kind', $kind)
            ->orderBy('position')
            ->with('card');
    }
}
