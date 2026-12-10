<?php

namespace Database\Factories;

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Scopes\MemberScope;
use App\Models\Spread;
use App\Models\SpreadCard;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Spread>
 */
class SpreadFactory extends Factory
{
    /**
     * Define the model's default state: a spread started today with no cards placed yet, belonging to the
     * signed-in member, or to a new one when nobody is signed in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = CarbonImmutable::now()->subMinutes(fake()->unique()->numberBetween(1, 100_000));

        return [
            'user_id' => fn (): int|UserFactory => MemberScope::selectedMemberId() ?? User::factory(),
            'date' => $startedAt->toDateString(),
            'started_at' => $startedAt,
            'significator_card_id' => Card::factory(),
            'question' => null,
            'reflection' => null,
            'interpretation' => null,
            'completed_at' => null,
        ];
    }

    /**
     * A spread started at a given moment, dated that day.
     */
    public function startedAt(CarbonImmutable $startedAt): static
    {
        return $this->state(fn (): array => [
            'date' => $startedAt->toDateString(),
            'started_at' => $startedAt,
        ]);
    }

    /**
     * A spread laid without a starting card, as one restored from before the member kept a daily record.
     */
    public function withoutStartingCard(): static
    {
        return $this->state(fn (): array => ['significator_card_id' => null]);
    }

    /**
     * A spread with all ten positions filled by distinct cards other than the significator. The interpretation is
     * left empty: build one through SpreadWriter when a test needs it.
     */
    public function complete(): static
    {
        return $this->state(fn (): array => ['completed_at' => CarbonImmutable::now()])
            ->afterCreating(function (Spread $spread): void {
                $cardIds = Card::query()
                    ->when($spread->significator_card_id !== null, fn (Builder $cards) => $cards->whereKeyNot($spread->significator_card_id))
                    ->inRandomOrder()
                    ->limit(count(CelticCrossPosition::cases()))
                    ->pluck('id')
                    ->all();

                foreach (CelticCrossPosition::cases() as $index => $position) {
                    SpreadCard::factory()->create([
                        'spread_id' => $spread->id,
                        'user_id' => $spread->user_id,
                        'position' => $position,
                        'card_id' => $cardIds[$index] ?? Card::factory(),
                    ]);
                }
            });
    }
}
