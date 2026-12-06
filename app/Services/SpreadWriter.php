<?php

namespace App\Services;

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Reading;
use App\Models\Spread;
use App\Models\SpreadCard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Lays the signed-in member's Celtic Cross spreads: starting one on today's card, placing and changing cards,
 * answering whether each rang true, the paragraph after, and deleting. Callers validate the request first.
 */
final class SpreadWriter
{
    public function __construct(private readonly SpreadInterpreter $interpreter) {}

    /**
     * Start a spread for today, laid on today's main card. The date and significator are fixed here, so a
     * spread finished after midnight keeps its date and a later change to the daily card leaves it alone.
     *
     * @return Spread|null The new spread, or null, creating nothing, when no card has been logged today
     */
    public function start(?string $question): ?Spread
    {
        $today = today();

        $significatorId = Reading::query()
            ->whereHas('day', fn (Builder $day) => $day->where('date', $today->toDateString()))
            ->value('card_id');

        if ($significatorId === null) {
            return null;
        }

        return Spread::query()->create([
            'date' => $today->toDateString(),
            'started_at' => now(),
            'significator_card_id' => $significatorId,
            'question' => filled($question) ? trim($question) : null,
        ]);
    }

    /**
     * Place a card in a position, or change the card already there, which clears that position's answer. Once all
     * ten positions are filled the spread is complete and its interpretation is built; changing a card after
     * that rebuilds it with the card notes as they are now.
     */
    public function place(Spread $spread, CelticCrossPosition $position, Card $card): Spread
    {
        return DB::transaction(function () use ($spread, $position, $card): Spread {
            $placed = SpreadCard::query()
                ->where('spread_id', $spread->id)
                ->where('position', $position->value)
                ->first();

            if ($placed?->card_id === $card->id) {
                return $spread;
            }

            if ($placed === null) {
                SpreadCard::query()->create([
                    'spread_id' => $spread->id,
                    'position' => $position,
                    'card_id' => $card->id,
                ]);
            } else {
                $placed->update(['card_id' => $card->id, 'rings_true' => null]);
            }

            $spread->load(['significator', 'cards.card']);

            if ($spread->firstEmptyPosition() === null) {
                $spread->update([
                    'completed_at' => $spread->completed_at ?? now(),
                    'interpretation' => $this->interpretationOf($spread),
                ]);
            }

            return $spread;
        });
    }

    /**
     * Record whether the card in a position rang true. Null clears the answer.
     */
    public function answer(Spread $spread, CelticCrossPosition $position, ?bool $ringsTrue): void
    {
        SpreadCard::query()
            ->where('spread_id', $spread->id)
            ->where('position', $position->value)
            ->firstOrFail()
            ->update(['rings_true' => $ringsTrue]);
    }

    /**
     * Save the member's paragraph on the spread. Empty clears it.
     */
    public function reflect(Spread $spread, ?string $reflection): void
    {
        $spread->update(['reflection' => filled($reflection) ? trim($reflection) : null]);
    }

    /**
     * Remove a spread with its cards, answers, paragraph and interpretation. The day and its reading are untouched.
     */
    public function delete(Spread $spread): void
    {
        DB::transaction(function () use ($spread): void {
            $spread->cards()->delete();
            $spread->delete();
        });
    }

    /**
     * Build the interpretation of a spread with every position filled, from the card notes as they are now.
     *
     * @return array<string, mixed>
     */
    public function interpretationOf(Spread $spread): array
    {
        $spread->loadMissing(['significator', 'cards.card']);

        return $this->interpreter->interpret(
            $spread->significator,
            $spread->cards->mapWithKeys(fn (SpreadCard $placed): array => [$placed->position->value => $placed->card])->all(),
        );
    }
}
