<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\Scopes\MemberScope;
use App\Models\User;
use App\Models\UserCard;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserCard>
 */
class UserCardFactory extends Factory
{
    /**
     * Define the model's default state: a member's note on a card, belonging to the signed-in member, or to a new
     * one when nobody is signed in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn (): int|UserFactory => MemberScope::selectedMemberId() ?? User::factory(),
            'card_id' => Card::factory(),
            'personal_note' => fake()->sentence(),
            'scan_token' => null,
        ];
    }

    /**
     * The member has a stored scan of the card.
     */
    public function scanned(): static
    {
        return $this->state(fn (array $attributes) => [
            'scan_token' => (string) Str::ulid(),
        ]);
    }
}
