<?php

namespace Database\Factories;

use App\Models\Scopes\MemberScope;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Theme>
 */
class ThemeFactory extends Factory
{
    /**
     * Define the model's default state: a theme belonging to the signed-in member, or to a new one when nobody
     * is signed in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn (): int|UserFactory => MemberScope::selectedMemberId() ?? User::factory(),
            'name' => fake()->unique()->word(),
        ];
    }
}
