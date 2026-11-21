<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\Reading;
use App\Models\ReadingCard;
use App\Models\Scopes\MemberScope;
use App\ReadingCardKind;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReadingCard>
 */
class ReadingCardFactory extends Factory
{
    /**
     * Define the model's default state: the first jumper of a reading.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reading_id' => Reading::factory(),
            'user_id' => fn (array $attributes): int => (int) Reading::withoutGlobalScope(MemberScope::class)
                ->whereKey($attributes['reading_id'])
                ->value('user_id'),
            'card_id' => Card::factory(),
            'kind' => ReadingCardKind::Jumper,
            'position' => 1,
        ];
    }

    /**
     * A clarifier at the given position.
     */
    public function clarifier(int $position = 1): static
    {
        return $this->state(fn (): array => [
            'kind' => ReadingCardKind::Clarifier,
            'position' => $position,
        ]);
    }
}
