<?php

use App\Models\Day;
use App\Models\Scopes\MemberScope;
use App\Models\Theme;
use App\Models\User;

beforeEach(function () {
    $this->member = User::factory()->create();
    $this->actingAs($this->member);
});

/**
 * A day on the date tagged with the named themes, creating any the member doesn't have yet.
 */
function themedDay(string $date, string ...$themes): Day
{
    $day = Day::factory()->onDate($date)->create();
    $day->themes()->attach(array_map(fn (string $name): int => Theme::findOrCreateByName($name)->id, $themes));

    return $day;
}

/**
 * The names of the themes on a date's day, alphabetically.
 *
 * @return list<string>
 */
function themesOn(string $date): array
{
    return Day::query()->where('date', $date)->sole()->themes->pluck('name')->sort()->values()->all();
}

function themeNamed(string $name): Theme
{
    return Theme::query()->where('name_hash', Theme::nameHashForCurrentMember($name))->sole();
}

/**
 * @return list<string>
 */
function themeNames(): array
{
    return Theme::sortedNames();
}

it('lists every theme alphabetically with how many days carry it and the latest of them', function () {
    themedDay('2026-10-02', 'money', 'Family');
    themedDay('2026-10-23', 'money');
    Theme::findOrCreateByName('unused');

    $themes = $this->get(route('themes'))->assertOk()->viewData('page')['props']['themes'];

    expect(array_map(fn (array $theme): array => [$theme['name'], $theme['days'], $theme['lastUsed']], $themes))
        ->toBe([
            ['Family', 1, '2 Oct 2026'],
            ['money', 2, '23 Oct 2026'],
            ['unused', 0, null],
        ])
        ->and($themes[1]['daysUrl'])->toContain('view=list')->toContain('theme=money');
});

it('renames a theme on every day it is on', function () {
    themedDay('2026-10-02', 'transtion');
    themedDay('2026-10-23', 'transtion');

    $this->patch(route('themes.update', themeNamed('transtion')), ['name' => '  transition '])
        ->assertRedirect(route('themes'));

    expect(themesOn('2026-10-02'))->toBe(['transition'])
        ->and(themesOn('2026-10-23'))->toBe(['transition'])
        ->and(themeNames())->toBe(['transition']);
});

it('changes only the case of a name without merging it into itself', function () {
    themedDay('2026-10-02', 'money');

    $this->patch(route('themes.update', themeNamed('money')), ['name' => 'Money'])->assertRedirect(route('themes'));

    expect(themesOn('2026-10-02'))->toBe(['Money'])
        ->and(themeNames())->toBe(['Money']);
});

it('merges a renamed theme into the theme that already has the name', function () {
    themedDay('2026-10-02', 'change', 'transition');
    themedDay('2026-10-23', 'transition');
    themedDay('2026-11-08', 'change');

    $this->patch(route('themes.update', themeNamed('transition')), ['name' => 'Change'])
        ->assertRedirect(route('themes'));

    expect(themesOn('2026-10-02'))->toBe(['change'])
        ->and(themesOn('2026-10-23'))->toBe(['change'])
        ->and(themesOn('2026-11-08'))->toBe(['change'])
        ->and(themeNames())->toBe(['change']);
});

it('merges one theme into another, keeping one copy on days that had both', function () {
    themedDay('2026-10-02', 'change', 'transition');
    themedDay('2026-10-23', 'transition');

    $this->post(route('themes.merge', themeNamed('transition')), ['into' => themeNamed('change')->id])
        ->assertRedirect(route('themes'));

    expect(themesOn('2026-10-02'))->toBe(['change'])
        ->and(themesOn('2026-10-23'))->toBe(['change'])
        ->and(themeNames())->toBe(['change']);
});

it('deletes a theme from every day and leaves the days alone', function () {
    themedDay('2026-10-02', 'money', 'family');
    themedDay('2026-10-23', 'money');

    $this->delete(route('themes.destroy', themeNamed('money')))->assertRedirect(route('themes'));

    expect(themesOn('2026-10-02'))->toBe(['family'])
        ->and(themesOn('2026-10-23'))->toBe([])
        ->and(Day::query()->count())->toBe(2)
        ->and(themeNames())->toBe(['family']);
});

it('rejects a blank or overlong name, and merging a theme into itself or nothing', function () {
    $theme = Theme::findOrCreateByName('money');

    $this->patch(route('themes.update', $theme), ['name' => '   '])->assertSessionHasErrors('name');
    $this->patch(route('themes.update', $theme), ['name' => str_repeat('a', 61)])->assertSessionHasErrors('name');
    $this->post(route('themes.merge', $theme), ['into' => $theme->id])->assertSessionHasErrors('into');
    $this->post(route('themes.merge', $theme), [])->assertSessionHasErrors('into');

    expect(themeNames())->toBe(['money']);
});

it('keeps each member to their own themes', function () {
    $theirs = Theme::factory()->for(User::factory())->create(['name' => 'secret']);
    $mine = Theme::findOrCreateByName('money');

    $this->patch(route('themes.update', $theirs), ['name' => 'mine now'])->assertNotFound();
    $this->post(route('themes.merge', $theirs), ['into' => $mine->id])->assertNotFound();
    $this->delete(route('themes.destroy', $theirs))->assertNotFound();
    $this->post(route('themes.merge', $mine), ['into' => $theirs->id])->assertSessionHasErrors('into');

    expect(array_column($this->get(route('themes'))->viewData('page')['props']['themes'], 'name'))->toBe(['money'])
        ->and(Theme::query()->withoutGlobalScope(MemberScope::class)->find($theirs->id)->name)->toBe('secret');
});

it('keeps the page private', function () {
    auth()->forgetGuards();

    $this->get(route('themes'))->assertRedirect(route('login'));
});
