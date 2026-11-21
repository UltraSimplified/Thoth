<?php

use App\Models\Day;
use App\Models\Reading;
use App\Models\ReadingCard;
use App\Models\Scopes\MemberScope;
use App\Models\User;
use Database\Seeders\DeckSeeder;
use Illuminate\Support\Facades\Auth;

it('refuses to query personal records when no member is selected', function () {
    Day::factory()->create();

    expect(fn () => Day::query()->get())
        ->toThrow(LogicException::class, 'No member is selected');
});

it('refuses to create a personal record with no owner when no member is selected', function () {
    expect(fn () => Day::query()->withoutGlobalScope(MemberScope::class)->create(['date' => '2026-10-12']))
        ->toThrow(LogicException::class, 'No member is selected');
});

it('returns only the signed-in member\'s records', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    Day::factory()->for($alice)->onDate('2026-10-11')->create();
    Day::factory()->for($bob)->onDate('2026-10-12')->create();
    Day::factory()->for($bob)->onDate('2026-10-13')->create();

    $this->actingAs($alice);
    expect(Day::query()->pluck('user_id')->all())->toBe([$alice->id]);

    $this->actingAs($bob);
    expect(Day::query()->count())->toBe(2);
});

it('gives a record created while signed in to that member', function () {
    $member = User::factory()->create();
    Auth::setUser($member);

    $day = Day::query()->create(['date' => '2026-10-12']);

    expect($day->user_id)->toBe($member->id)
        ->and($day->user->is($member))->toBeTrue();
});

it('lets code that spans members remove the scope explicitly', function () {
    Day::factory()->count(2)->create();

    expect(Day::query()->withoutGlobalScope(MemberScope::class)->count())->toBe(2);
});

it('gives a factory-made reading and its jumper the owner of the day', function () {
    $this->seed(DeckSeeder::class);
    $member = User::factory()->create();
    $day = Day::factory()->for($member)->create();

    $reading = Reading::factory()->for($day)->create();
    $jumper = ReadingCard::factory()->for($reading)->create();

    expect($reading->user_id)->toBe($member->id)
        ->and($jumper->user_id)->toBe($member->id);
});
