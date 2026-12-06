<?php

namespace Database\Factories;

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Scopes\MemberScope;
use App\Models\Spread;
use App\Models\SpreadCard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpreadCard>
 */
class SpreadCardFactory extends Factory
{
    /**
     * Define the model's default state: the first card of a spread, not yet answered.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'spread_id' => Spread::factory(),
            'user_id' => fn (array $attributes): int => (int) Spread::withoutGlobalScope(MemberScope::class)
                ->whereKey($attributes['spread_id'])
                ->value('user_id'),
            'position' => CelticCrossPosition::Heart,
            'card_id' => Card::factory(),
            'rings_true' => null,
        ];
    }
}
