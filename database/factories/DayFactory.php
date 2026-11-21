<?php

namespace Database\Factories;

use App\Models\Day;
use App\Models\Scopes\MemberScope;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Day>
 */
class DayFactory extends Factory
{
    /**
     * Define the model's default state: a note-only day in the last thirty days, belonging to the signed-in
     * member, or to a new one when nobody is signed in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn (): int|UserFactory => MemberScope::selectedMemberId() ?? User::factory(),
            'date' => CarbonImmutable::today()->subDays(fake()->numberBetween(0, 30))->toDateString(),
            'event_note' => null,
            'outcome_note' => null,
            'resonated' => null,
        ];
    }

    /**
     * A day on a specific date (YYYY-MM-DD).
     */
    public function onDate(string $date): static
    {
        return $this->state(fn (): array => ['date' => $date]);
    }
}
