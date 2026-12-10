<?php

namespace App\Models;

use App\CelticCrossPosition;
use App\Models\Concerns\BelongsToMember;
use Carbon\CarbonInterface;
use Database\Factories\SpreadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A Celtic Cross laid now and then on top of the day's own card, or with no starting card when it came in from a
 * backup. Kept apart from the daily reading, so it never counts towards the statistics, draw counts or card
 * appearances (see the spread-readings spec).
 *
 * @property int $id
 * @property int $user_id The member this record belongs to
 * @property string $kind
 * @property Carbon $date The day the spread was started; it keeps this date when finished after midnight
 * @property Carbon $started_at When the spread was started; a backup restores over the spread with the same time
 * @property int|null $significator_card_id The day's main card when the spread was started, or null for a spread laid without one
 * @property string|null $question
 * @property string|null $reflection The member's paragraph after reading the interpretation
 * @property array{lines: list<array<string, mixed>>, summary: array<string, mixed>}|null $interpretation As built when the spread was completed or a card changed
 * @property Carbon|null $completed_at When the tenth position was filled
 * @property-read Card|null $significator
 */
#[Fillable(['date', 'started_at', 'significator_card_id', 'question', 'reflection', 'interpretation', 'completed_at'])]
class Spread extends Model
{
    /** @use HasFactory<SpreadFactory> */
    use BelongsToMember, HasFactory;

    /**
     * Free text, including the interpretation built from the member's card notes, is encrypted at rest with
     * the app key (see the member-privacy spec).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'question' => 'encrypted',
            'reflection' => 'encrypted',
            'interpretation' => 'encrypted:array',
        ];
    }

    /**
     * The day's main card the spread was laid on, if it was laid on one.
     *
     * @return BelongsTo<Card, $this>
     */
    public function significator(): BelongsTo
    {
        return $this->belongsTo(Card::class, 'significator_card_id');
    }

    /**
     * The cards placed so far, in position order.
     *
     * @return HasMany<SpreadCard, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(SpreadCard::class)->orderBy('position');
    }

    /**
     * The card in position 1, the heart of the spread, once it is placed. The list shows it for a spread laid
     * without a starting card.
     *
     * @return HasOne<SpreadCard, $this>
     */
    public function heart(): HasOne
    {
        return $this->hasOne(SpreadCard::class)->where('position', CelticCrossPosition::Heart->value);
    }

    /**
     * The spreads laid on a day, in the order they were started. A spread finds its day by date rather than
     * by key, so removing a day or its reading never touches it.
     *
     * @param  Builder<Spread>  $query
     */
    #[Scope]
    protected function onDate(Builder $query, CarbonInterface $date): void
    {
        $query->where('date', $date->toDateString())->orderBy('started_at');
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * The first position still waiting for a card, or null once all ten are filled.
     */
    public function firstEmptyPosition(): ?CelticCrossPosition
    {
        $filled = $this->cards->map(fn (SpreadCard $placed): int => $placed->position->value)->all();

        foreach (CelticCrossPosition::cases() as $position) {
            if (! in_array($position->value, $filled, true)) {
                return $position;
            }
        }

        return null;
    }
}
